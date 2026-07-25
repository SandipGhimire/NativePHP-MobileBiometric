<?php

namespace Sandip\Biometric\Native;

use Illuminate\Support\ServiceProvider;
use Sandip\Biometric\Native\Commands\CopyAssetsCommand;
use Sandip\Biometric\Native\Http\Middleware\EnsureBiometricVerified;

class BiometricsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Biometrics::class, fn () => new Biometrics);
    }

    public function boot(): void
    {
        $this->app['router']->aliasMiddleware('biometric.verified', EnsureBiometricVerified::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                CopyAssetsCommand::class,
            ]);
        }
    }
}
