<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

final readonly class VenueData
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $notes,
    ) {}
}
