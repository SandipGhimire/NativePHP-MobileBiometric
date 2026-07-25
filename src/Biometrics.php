<?php

namespace Sandip\Biometric\Native;

class Biometrics
{
    protected static bool $unlocked = false;

    public function prompt(): PendingBiometricPrompt
    {
        return new PendingBiometricPrompt;
    }

    public function unlock(): void
    {
        static::$unlocked = true;
    }

    public function lock(): void
    {
        static::$unlocked = false;
    }

    public function isUnlocked(): bool
    {
        return static::$unlocked;
    }
}
