<?php

declare(strict_types=1);

namespace App\Features\Standings\Events;

use App\Features\Standings\Enums\StandingView;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class StandingsRecomputed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public StandingView $view,
        public int $snapshotId,
        public CarbonImmutable $computedAt,
        public bool $changed,
    ) {}
}
