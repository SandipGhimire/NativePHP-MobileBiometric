<?php

namespace Sandip\Biometric\Native;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Sandip\Biometric\Native\Events\Biometric\Completed;

class PendingBiometricPrompt
{
    protected ?string $id = null;

    protected string $eventClass = Completed::class;

    protected ?string $title = null;

    protected ?string $subtitle = null;

    protected ?string $cancelText = null;

    protected bool $allowDeviceCredential = false;

    protected bool $started = false;

    public function id(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getId(): string
    {
        return $this->id ??= (string) Str::uuid();
    }

    public function event(string $eventClass): self
    {
        if (! class_exists($eventClass)) {
            throw new InvalidArgumentException("Event class {$eventClass} does not exist.");
        }

        $this->eventClass = $eventClass;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function subtitle(string $subtitle): self
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    public function cancelText(string $cancelText): self
    {
        $this->cancelText = $cancelText;

        return $this;
    }

    public function allowDeviceCredential(bool $allow = true): self
    {
        $this->allowDeviceCredential = $allow;

        return $this;
    }

    public function remember(): self
    {
        session()->flash('_biometric_prompt_id', $this->getId());

        return $this;
    }

    public static function lastId(): ?string
    {
        return session('_biometric_prompt_id');
    }

    public function prompt(): bool
    {
        if ($this->started) {
            return false;
        }

        $this->started = true;

        if (! function_exists('nativephp_call')) {
            return false;
        }

        $result = nativephp_call('Biometrics.Prompt', json_encode(array_filter([
            'id' => $this->getId(),
            'event' => $this->eventClass,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'cancelText' => $this->cancelText,
            'allowDeviceCredential' => $this->allowDeviceCredential ?: null,
        ])));

        if (! $result) {
            return false;
        }

        $decoded = json_decode($result, true);

        return ! (isset($decoded['status']) && $decoded['status'] === 'error');
    }

    public function __destruct()
    {
        if (! $this->started) {
            $this->prompt();
        }
    }
}
