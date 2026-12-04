<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class PushSubscriptionData
{
    public function __construct(
        public int $id,
        public bool $created,
    ) {}
}
