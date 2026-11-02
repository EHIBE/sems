<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\StandingsRefresh;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Shared\Authorization\ActorData;

final readonly class RecomputeAfterScoringChange implements StandingsRefresh
{
    public function __construct(private RecomputeStandingsAction $recompute) {}

    public function afterScoringChange(int $editionId): void
    {
        $this->recompute->execute(ActorData::system(), $editionId);
    }
}
