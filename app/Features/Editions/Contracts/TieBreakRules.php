<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

use App\Features\Editions\DTOs\TieBreakRuleData;

interface TieBreakRules
{
    /**
     * @return array<int, TieBreakRuleData>
     */
    public function forEdition(int $editionId): array;
}
