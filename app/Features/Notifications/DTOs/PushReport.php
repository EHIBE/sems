<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class PushReport
{
    public function __construct(
        public bool $delivered,
        public bool $expired = false,
    ) {}
}
