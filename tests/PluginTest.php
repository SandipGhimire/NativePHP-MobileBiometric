<?php

use Sandip\Biometric\Native\Biometrics;
use Sandip\Biometric\Native\Events\Biometric\Completed;
use Sandip\Biometric\Native\PendingBiometricPrompt;

beforeEach(function () {
    $this->pluginPath = dirname(__DIR__);
    $this->manifestPath = $this->pluginPath.'/nativephp.json';
});

describe('Plugin Manifest', function () {
    it('has a valid nativephp.json file', function () {
        expect(file_exists($this->manifestPath))->toBeTrue();

        json_decode(file_get_contents($this->manifestPath), true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE);
    });

    it('has required fields', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest)->toHaveKeys(['name', 'namespace', 'bridge_functions']);
        expect($manifest['name'])->toBe('sghimire/mobile-biometric');
        expect($manifest['namespace'])->toBe('Biometric');
    });

    it('registers its own Biometrics.Prompt bridge function, distinct from the paid plugin', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        $names = array_column($manifest['bridge_functions'], 'name');

        expect($names)->toBe(['Biometrics.Prompt']);

        foreach ($manifest['bridge_functions'] as $function) {
            expect($function)->toHaveKeys(['name']);
            expect($function)->toHaveAnyKeys(['android', 'ios']);
        }
    });

    it('requests biometric permission on Android', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['android']['permissions'])->toContain('android.permission.USE_BIOMETRIC');
    });

    it('declares the NSFaceIDUsageDescription iOS requires for Face ID', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['ios']['info_plist'] ?? [])->toHaveKey('NSFaceIDUsageDescription');
    });

    it('declares the Completed event it dispatches', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['events'])->toBe(['Sandip\\Biometric\\Native\\Events\\Biometric\\Completed']);
    });
});

describe('Native Code', function () {
    it('has Android Kotlin file', function () {
        $kotlinFile = $this->pluginPath.'/resources/android/BiometricFunctions.kt';

        expect(file_exists($kotlinFile))->toBeTrue();

        $content = file_get_contents($kotlinFile);
        expect($content)->toContain('package com.sandip.plugins.biometric');
        expect($content)->toContain('object BiometricFunctions');
        expect($content)->toContain('BridgeFunction');
    });

    it('has iOS Swift file', function () {
        $swiftFile = $this->pluginPath.'/resources/ios/BiometricFunctions.swift';

        expect(file_exists($swiftFile))->toBeTrue();

        $content = file_get_contents($swiftFile);
        expect($content)->toContain('enum BiometricFunctions');
        expect($content)->toContain('BridgeFunction');
    });

    it('has matching bridge function classes in native code', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        $kotlinContent = file_get_contents($this->pluginPath.'/resources/android/BiometricFunctions.kt');
        $swiftContent = file_get_contents($this->pluginPath.'/resources/ios/BiometricFunctions.swift');

        foreach ($manifest['bridge_functions'] as $function) {
            if (isset($function['android'])) {
                $parts = explode('.', $function['android']);
                $className = end($parts);
                expect($kotlinContent)->toContain("class {$className}");
            }

            if (isset($function['ios'])) {
                $parts = explode('.', $function['ios']);
                $className = end($parts);
                expect($swiftContent)->toContain("class {$className}");
            }
        }
    });

    it('fires the Completed event asynchronously instead of blocking the bridge thread', function () {
        $kotlinContent = file_get_contents($this->pluginPath.'/resources/android/BiometricFunctions.kt');
        $swiftContent = file_get_contents($this->pluginPath.'/resources/ios/BiometricFunctions.swift');

        expect($kotlinContent)->toContain('NativeActionCoordinator.dispatchEvent');
        expect($swiftContent)->toContain('LaravelBridge.shared.send');
    });
});

describe('PHP Classes', function () {
    it('has service provider', function () {
        $file = $this->pluginPath.'/src/BiometricsServiceProvider.php';
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)->toContain('namespace Sandip\Biometric\Native');
        expect($content)->toContain('class BiometricsServiceProvider');
        expect($content)->toContain("aliasMiddleware('biometric.verified'");
    });

    it('has facade', function () {
        $file = $this->pluginPath.'/src/Facades/Biometrics.php';
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)->toContain('namespace Sandip\Biometric\Native\Facades');
        expect($content)->toContain('class Biometrics extends Facade');
    });

    it('has main implementation class, event, attribute, and middleware', function () {
        expect(file_exists($this->pluginPath.'/src/Biometrics.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/PendingBiometricPrompt.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Events/Biometric/Completed.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Attributes/OnNative.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Http/Middleware/EnsureBiometricVerified.php'))->toBeTrue();
    });
});

describe('Biometrics manager', function () {
    it('tracks the app unlock state for the process lifetime', function () {
        $biometrics = new Biometrics;

        expect($biometrics->isUnlocked())->toBeFalse();

        $biometrics->unlock();
        expect($biometrics->isUnlocked())->toBeTrue();

        $biometrics->lock();
        expect($biometrics->isUnlocked())->toBeFalse();
    });

    it('shares unlock state across instances (process-lifetime, not per-instance)', function () {
        (new Biometrics)->unlock();

        expect((new Biometrics)->isUnlocked())->toBeTrue();

        (new Biometrics)->lock();
    });

    it('returns a fluent PendingBiometricPrompt from prompt()', function () {
        expect((new Biometrics)->prompt())->toBeInstanceOf(PendingBiometricPrompt::class);
    });
});

describe('PendingBiometricPrompt', function () {
    it('generates an id lazily and remembers it', function () {
        $prompt = new PendingBiometricPrompt;
        $id = $prompt->getId();

        expect($id)->toBeString()->not->toBeEmpty();
        expect($prompt->getId())->toBe($id);
    });

    it('uses an explicitly set id instead of generating one', function () {
        $prompt = (new PendingBiometricPrompt)->id('secure-action-auth');

        expect($prompt->getId())->toBe('secure-action-auth');
    });

    it('rejects a custom event class that does not exist', function () {
        (new PendingBiometricPrompt)->event('Not\\A\\Real\\Class');
    })->throws(InvalidArgumentException::class);

    it('accepts the default Completed event class', function () {
        expect((new PendingBiometricPrompt)->event(Completed::class))->toBeInstanceOf(PendingBiometricPrompt::class);
    });

    it('chains fluent configuration methods', function () {
        $prompt = (new PendingBiometricPrompt)
            ->title('Unlock')
            ->subtitle('Confirm it\'s you')
            ->cancelText('Not now')
            ->allowDeviceCredential();

        expect($prompt)->toBeInstanceOf(PendingBiometricPrompt::class);
    });

    it('returns false when started outside a native runtime', function () {
        expect((new PendingBiometricPrompt)->prompt())->toBeFalse();
    });

    it('refuses to start twice', function () {
        $prompt = new PendingBiometricPrompt;
        $prompt->prompt();

        expect($prompt->prompt())->toBeFalse();
    });
});

describe('Completed event', function () {
    it('carries success, id, and message', function () {
        $event = new Completed(success: true, id: 'abc', message: null);

        expect($event->success)->toBeTrue();
        expect($event->id)->toBe('abc');
        expect($event->message)->toBeNull();
    });

    it('defaults id and message to null', function () {
        $event = new Completed(success: false);

        expect($event->id)->toBeNull();
        expect($event->message)->toBeNull();
    });
});

describe('Composer Configuration', function () {
    it('has valid composer.json', function () {
        $composerPath = $this->pluginPath.'/composer.json';
        expect(file_exists($composerPath))->toBeTrue();

        $composer = json_decode(file_get_contents($composerPath), true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE);
        expect($composer['type'])->toBe('nativephp-plugin');
        expect($composer['extra']['nativephp']['manifest'])->toBe('nativephp.json');
        expect($composer['autoload']['psr-4'])->toHaveKey('Sandip\\Biometric\\Native\\');
    });
});

describe('Lifecycle Hooks', function () {
    it('has copy_assets hook command', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['hooks']['copy_assets'] ?? null)->not->toBeNull();

        $commandFile = $this->pluginPath.'/src/Commands/CopyAssetsCommand.php';
        expect(file_exists($commandFile))->toBeTrue();
    });

    it('copy_assets command extends NativePluginHookCommand', function () {
        $content = file_get_contents($this->pluginPath.'/src/Commands/CopyAssetsCommand.php');

        expect($content)->toContain('extends NativePluginHookCommand');
        expect($content)->toContain('use Native\Mobile\Plugins\Commands\NativePluginHookCommand');
    });

    it('copy_assets command has correct signature', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);
        $expectedSignature = $manifest['hooks']['copy_assets'];

        $content = file_get_contents($this->pluginPath.'/src/Commands/CopyAssetsCommand.php');

        expect($content)->toContain('$signature = \''.$expectedSignature.'\'');
    });
});
