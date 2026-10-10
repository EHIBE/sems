<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Shared\Authorization\ActorData;

final readonly class OfficialScope
{
    public function __construct(
        private OfficialPointer $pointer,
        private RecomputeStandingsAction $standings,
    ) {}

    public function adopt(ActorData $actor, ResultVersionData $version, int $editionId): void
    {
        $this->pointer->point($actor, $version->roundId, $version);

        if ($version->isFinalRanking()) {
            $this->standings->execute($actor, $editionId);
        }
    }
}
