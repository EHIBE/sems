<?php

declare(strict_types=1);

namespace App\Features\Verification\Listeners;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Events\SegmentDeductionsChanged;
use App\Features\Submissions\Actions\CreateRevisionAction;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultReopened;
use App\Features\Verification\Support\PageantScores;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\ConnectionInterface;

final class SubmitPageantRanking implements ShouldQueue
{
    public const string REMARKS = 'Built from the approved segment scores and their weights.';

    public const string REBUILT_REASON = 'Rebuilt from the segment scores after a change while the final ranking was reopened.';

    public int $tries = 3;

    public function __construct(
        private readonly EventCatalog $events,
        private readonly PageantScores $scores,
        private readonly ResultVersions $versions,
        private readonly SubmitResultAction $submit,
        private readonly CreateRevisionAction $revise,
        private readonly TransitionResultVersionAction $transition,
        private readonly ConnectionInterface $database,
        private readonly RoundCatalog $rounds,
    ) {}

    public function handle(ResultApproved|ResultReopened|SegmentDeductionsChanged $changed): void
    {
        $pageant = $this->pageantOf($changed);

        if (! $pageant instanceof EventData) {
            return;
        }

        $scores = $this->scores->official($pageant);

        if (! $scores->isComplete()) {
            return;
        }

        $entries = array_map(
            static fn (PageantPlacementData $placement): ResultEntryData => new ResultEntryData($placement->entryId, EntryStatus::Competing, $placement->rank, $placement->totalThousandths),
            $scores->placements,
        );

        if ($pageant->officialVersionId === null && ! $pageant->isLocked()) {
            $this->submitFirst($pageant, $entries);

            return;
        }

        $this->rebuildReopened($pageant, $entries);
    }

    private function pageantOf(ResultApproved|ResultReopened|SegmentDeductionsChanged $changed): ?EventData
    {
        $eventId = match (true) {
            $changed instanceof SegmentDeductionsChanged => $this->events->find($changed->segmentEventId)?->parentEventId,
            $changed instanceof ResultReopened => $changed->roundId === null ? $changed->eventId : null,
            default => $changed->roundId === null || $this->rounds->find($changed->roundId)?->isTiebreaker === true ? $this->events->find($changed->eventId)?->parentEventId : null,
        };

        $pageant = $eventId === null ? null : $this->events->find($eventId);

        return $pageant instanceof EventData && $pageant->isPageant ? $pageant : null;
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    private function submitFirst(EventData $pageant, array $entries): void
    {
        $newest = $this->versions->latestInScope($pageant->id, null);

        if ($newest instanceof ResultVersionData && $newest->state->isAwaitingReview() && $this->lines($newest->entries) === $this->lines($entries)) {
            return;
        }

        $this->submit->execute(ActorData::system(), new NewResultData($pageant->id, null, null, null, $entries, self::REMARKS, 0));
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    private function rebuildReopened(EventData $pageant, array $entries): void
    {
        $revision = $this->versions->latestInScope($pageant->id, null);
        $official = $pageant->officialVersionId === null ? null : $this->versions->find($pageant->officialVersionId);

        if (! $revision instanceof ResultVersionData || $revision->state !== VersionState::Reopened || ! $official instanceof ResultVersionData) {
            return;
        }

        if ($this->lines($revision->entries) === $this->lines($entries)) {
            return;
        }

        $this->database->transaction(function () use ($revision, $official, $entries): void {
            $this->transition->execute(ActorData::system(), new TransitionData($revision->id, $revision->versionNumber, VersionTransition::Discard, reason: self::REBUILT_REASON));
            $this->revise->execute(ActorData::system(), new RevisionData($official->id, $official->versionNumber, RevisionKind::Reopened, $entries, self::REMARKS, reason: self::REBUILT_REASON));
        });
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<int, array{int|null, int|null}>
     */
    private function lines(array $entries): array
    {
        $lines = [];

        foreach ($entries as $entry) {
            $lines[$entry->eventEntryId] = [$entry->rank, $entry->rawScoreThousandths];
        }

        ksort($lines);

        return $lines;
    }
}
