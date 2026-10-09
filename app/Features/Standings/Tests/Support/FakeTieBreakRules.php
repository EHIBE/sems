<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\DTOs\TieBreakRuleData;

final class FakeTieBreakRules implements TieBreakRules
{
    /**
     * @var array<int, array<int, TieBreakRuleData>>
     */
    private array $rules = [];

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    public function set(int $editionId, array $rules): void
    {
        $this->rules[$editionId] = $rules;
    }

    public function forEdition(int $editionId): array
    {
        return $this->rules[$editionId] ?? [];
    }
}
