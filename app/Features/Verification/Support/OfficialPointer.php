<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Actions\SetOfficialVersionAction;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Actions\SetOfficialRoundVersionAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Exceptions\DependentRoundPlayedException;
use App\Features\Verification\Exceptions\PageantCrownApprovedException;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Shared\Authorization\ActorData;

final readonly class OfficialPointer
{
    public function __construct(
        private SetOfficialVersionAction $eventPointer,
        private SetOfficialRoundVersionAction $roundPointer,
        private RoundCatalog $rounds,
        private Subjects $subjects,
        private RoundResults $results,
        private ResultVersions $versions,
    ) {}

    public function point(ActorData $actor, ?int $roundId, ResultVersionData $version): void
    {
        if ($roundId === null) {
            $this->ensureFinalRanking($version);
            $this->guardPageantCrown($version);
            $this->eventPointer->execute($actor, $version->eventId, $version->id);

            return;
        }

        $round = $this->roundOf($roundId, $version);

        $this->guardDependentRounds($round, $version);
        $this->guardTiebreaker($round);

        $this->roundPointer->execute($actor, $round->id, $version->id);
    }

    public function currentVersionId(ResultVersionData $version): ?int
    {
        if ($version->roundId === null) {
            return $this->subjects->event($version->eventId)->officialVersionId;
        }

        return $this->roundOf($version->roundId, $version)->officialVersionId;
    }

    private function guardDependentRounds(RoundData $round, ResultVersionData $version): void
    {
        if (! $round->isMatch() || $round->officialVersionId === null || $round->officialVersionId === $version->id) {
            return;
        }

        $before = $this->results->outcomes([$round->id => $round->officialVersionId])[$round->id] ?? null;
        $after = $this->results->outcomes([$round->id => $version->id])[$round->id] ?? null;

        if ($before?->winnerEntryId === $after?->winnerEntryId && $before?->loserEntryId === $after?->loserEntryId) {
            return;
        }

        $latest = $this->versions->latestPerScope($round->eventId);

        foreach ($this->rounds->forEvent($round->eventId) as $dependent) {
            $state = ($latest[$dependent->id] ?? null)?->state;

            if (! in_array($state, [VersionState::Submitted, VersionState::UnderReview, VersionState::Approved, VersionState::Locked], true)) {
                continue;
            }

            foreach ($dependent->sides as $side) {
                if ($side->sourceRoundId === $round->id) {
                    throw DependentRoundPlayedException::for($round->name, $dependent->name, $dependent->id);
                }
            }
        }
    }

    private function guardTiebreaker(RoundData $round): void
    {
        $segment = $round->isTiebreaker ? $this->subjects->event($round->eventId) : null;
        $pageant = $segment?->parentEventId === null ? null : $this->subjects->event($segment->parentEventId);

        if (! $pageant instanceof EventData || ($pageant->officialVersionId === null && ! $pageant->isLocked()) || $this->versions->latestInScope($pageant->id, null)?->state === VersionState::Reopened) {
            return;
        }

        throw PageantCrownApprovedException::forTiebreaker($pageant->name);
    }

    private function guardPageantCrown(ResultVersionData $version): void
    {
        $segment = $this->subjects->event($version->eventId);

        if ($segment->parentEventId === null || $segment->officialVersionId === null || $segment->officialVersionId === $version->id) {
            return;
        }

        $pageant = $this->subjects->event($segment->parentEventId);

        if (($pageant->officialVersionId !== null || $pageant->isLocked()) && $this->versions->latestInScope($pageant->id, null)?->state !== VersionState::Reopened) {
            throw PageantCrownApprovedException::for($segment->name, $pageant->name);
        }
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
