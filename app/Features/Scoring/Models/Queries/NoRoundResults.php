<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Scoring\Contracts\RoundResults;

final readonly class NoRoundResults implements RoundResults
{
    public function outcomes(array $officialVersionIds): array
    {
        return [];
    }

    public function withResults(array $roundIds): array
    {
        return [];
    }
}
