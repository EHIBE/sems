<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

use App\Features\Health\Enums\HealthStatus;

final readonly class HealthCardData
{
    public function __construct(
        public string $name,
        public string $value,
        public HealthStatus $status,
        public string $detail,
        public string $summary,
    ) {}
}
