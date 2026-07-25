<?php

namespace Sandip\Biometric\Native\Commands;

use Native\Mobile\Plugins\Commands\NativePluginHookCommand;

class CopyAssetsCommand extends NativePluginHookCommand
{
    protected $signature = 'nativephp:mobile-biometric:copy-assets';

    protected $description = 'Copy assets for the Biometric plugin';

    public function handle(): int
    {
        if ($this->isAndroid()) {
            $this->copyAndroidAssets();
        }

        if ($this->isIos()) {
            $this->copyIosAssets();
        }

        return self::SUCCESS;
    }

    protected function copyAndroidAssets(): void
    {
        $this->info('No Android assets to copy for Biometric');
    }

    protected function copyIosAssets(): void
    {
        $this->info('No iOS assets to copy for Biometric');
    }
}
