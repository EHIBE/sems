<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Queries;

use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Models\TieBreakRule;

final readonly class EloquentTieBreakRules implements TieBreakRules
{
    private const array COLUMNS = ['id', 'edition_id', 'position', 'rule_type', 'param_event_id', 'param_category_id'];

    public function forEdition(int $editionId): array
    {
        return TieBreakRule::query()
            ->where('edition_id', $editionId)
            ->orderBy('position')
            ->get(self::COLUMNS)
            ->map(fn (TieBreakRule $rule): TieBreakRuleData => $rule->toData())
            ->all();
    }
}
