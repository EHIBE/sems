<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DayOptionData
{
    public function __construct(
        public string $date,
        public string $label,
    ) {}
}
