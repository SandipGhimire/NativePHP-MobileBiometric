<?php

namespace Sandip\Biometric\Native\Facades;

use Illuminate\Support\Facades\Facade;
use Sandip\Biometric\Native\PendingBiometricPrompt;

class Biometrics extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Sandip\Biometric\Native\Biometrics::class;
    }
}
