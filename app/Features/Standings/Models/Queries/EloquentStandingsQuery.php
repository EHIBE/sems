<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\StandingsSnapshotCodec;

final readonly class EloquentStandingsQuery implements StandingsQuery
{
    public function __construct(private StandingsSnapshotCodec $codec) {}

    public function latest(int $editionId, StandingView $view): ?StandingsData
    {
        $snapshot = StandingSnapshot::latestFor($editionId, $view);

        return $snapshot instanceof StandingSnapshot ? $this->codec->data($snapshot) : null;
    }
}
