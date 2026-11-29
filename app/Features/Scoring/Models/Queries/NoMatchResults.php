<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Scoring\Contracts\MatchResults;

final readonly class NoMatchResults implements MatchResults
{
    public function forVersions(array $officialVersionIds): array
    {
        return [];
    }
}
