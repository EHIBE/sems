<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Models\TieDecision;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(30)]
final readonly class PurgeStandingsAction implements RehearsalPurger
{
    public function execute(int $editionId): void
    {
        StandingSnapshot::query()->where('edition_id', $editionId)->delete();
        TieDecision::query()->where('edition_id', $editionId)->delete();
        Deduction::query()->where('edition_id', $editionId)->delete();
        AwardWinner::query()->whereIn('award_id', Award::query()->select('id')->where('edition_id', $editionId))->delete();
        Addition::query()->where('edition_id', $editionId)->delete();
        Deliberation::query()->where('edition_id', $editionId)->delete();
    }
}
