<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class DeliveryTarget
{
    public function __construct(
        public string $type,
        public ?int $id,
    ) {}
}
