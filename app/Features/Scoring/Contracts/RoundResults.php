<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\MatchOutcomeData;

interface RoundResults
{
    /**
     * @param  array<int, int>  $officialVersionIds  The official version id of each round, keyed by round id
     * @return array<int, MatchOutcomeData> The winner and loser of each round whose official result decides one, keyed by round id
     */
    public function outcomes(array $officialVersionIds): array;

    /**
     * @param  list<int>  $roundIds
     * @return list<int> The rounds that have a result that is not rejected or discarded
     */
    public function withResults(array $roundIds): array;
}
