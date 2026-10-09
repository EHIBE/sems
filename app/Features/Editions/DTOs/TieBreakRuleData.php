<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use App\Features\Editions\Enums\TieRuleType;

final readonly class TieBreakRuleData
{
    public function __construct(
        public int $position,
        public TieRuleType $type,
        public ?int $parameterEventId = null,
        public ?int $parameterCategoryId = null,
    ) {}
}
