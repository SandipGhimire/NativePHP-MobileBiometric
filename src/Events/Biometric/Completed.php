<?php

namespace Sandip\Biometric\Native\Events\Biometric;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class Completed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public bool $success,
        public ?string $id = null,
        public ?string $message = null,
    ) {}
}
