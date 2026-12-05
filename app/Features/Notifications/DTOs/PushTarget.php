<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class PushTarget
{
    public function __construct(
        public string $endpoint,
        public string $p256dh,
        public string $auth,
    ) {}
}
