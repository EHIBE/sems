<?php

declare(strict_types=1);

namespace App\Features\Coverage\DTOs;

use App\Features\Coverage\Enums\StaffRole;

final readonly class StaffData
{
    public function __construct(
        public int $id,
        public int $editionId,
        public string $name,
        public StaffRole $role,
        public bool $isActive,
    ) {}
}
