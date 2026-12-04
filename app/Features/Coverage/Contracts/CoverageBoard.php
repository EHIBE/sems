<?php

declare(strict_types=1);

namespace App\Features\Coverage\Contracts;

use App\Features\Coverage\DTOs\RoundCoverageData;

interface CoverageBoard
{
    /**
     * @param  list<int>  $roundIds
     * @return array<int, RoundCoverageData> One entry per requested round, keyed by round id. A round with no row reads as Pending with nobody assigned
     */
    public function forRounds(array $roundIds): array;
}
