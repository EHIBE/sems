<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\MatchResultData;

interface MatchResults
{
    /**
     * @param  array<int, int>  $officialVersionIds  The official version id of each match round, keyed by round id
     * @return array<int, MatchResultData> The ranks and scores of each round's official result, keyed by round id
     */
    public function forVersions(array $officialVersionIds): array;
}
