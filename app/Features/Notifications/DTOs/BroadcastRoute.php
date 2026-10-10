<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class BroadcastRoute
{
    public function __construct(
        public string $channel,
        public DeliveryTarget $target,
    ) {}
}
