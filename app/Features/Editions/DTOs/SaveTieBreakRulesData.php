<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

final readonly class SaveTieBreakRulesData
{
    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    public function __construct(
        public int $editionId,
        public array $rules,
    ) {}
}
