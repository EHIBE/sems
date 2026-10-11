<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class RoundEntryData
{
    public function __construct(
        public int $id,
        public string $departmentCode,
        public string $departmentName,
        public int $order,
    ) {}
}
