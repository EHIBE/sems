<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Actions\SetOfficialVersionAction;
use App\Features\Scoring\Actions\SetOfficialRoundVersionAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Shared\Authorization\ActorData;

final readonly class OfficialPointer
{
    public function __construct(
        private SetOfficialVersionAction $eventPointer,
        private SetOfficialRoundVersionAction $roundPointer,
        private RoundCatalog $rounds,
        private Subjects $subjects,
    ) {}

    public function point(ActorData $actor, ?int $roundId, ResultVersionData $version): void
    {
        if ($roundId === null) {
            $this->ensureFinalRanking($version);
            $this->eventPointer->execute($actor, $version->eventId, $version->id);

            return;
        }

        $round = $this->roundOf($roundId, $version);

        $this->roundPointer->execute($actor, $round->id, $version->id);
    }

    public function currentVersionId(ResultVersionData $version): ?int
    {
        if ($version->roundId === null) {
            return $this->subjects->event($version->eventId)->officialVersionId;
        }

        return $this->roundOf($version->roundId, $version)->officialVersionId;
    }

    private function ensureFinalRanking(ResultVersionData $version): void
    {
        if ($version->roundId !== null) {
            throw ScopeMismatchException::versionNotInFinalRanking($version->id);
        }
    }

    private function roundOf(int $roundId, ResultVersionData $version): RoundData
    {
        if ($version->roundId !== $roundId) {
            throw ScopeMismatchException::versionNotInRound($version->id, $roundId);
        }

        $round = $this->rounds->find($roundId);

        if (! $round instanceof RoundData || $round->eventId !== $version->eventId) {
            throw ScopeMismatchException::roundNotInEvent($roundId, $version->eventId);
        }

        return $round;
    }
}
