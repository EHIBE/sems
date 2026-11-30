<?php

declare(strict_types=1);

namespace App\Features\Verification\Listeners;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Support\PageantScores;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SubmitPageantRanking implements ShouldQueue
{
    public const string REMARKS = 'Built from the approved segment scores and their weights.';

    public int $tries = 3;

    public function __construct(
        private readonly EventCatalog $events,
        private readonly PageantScores $scores,
        private readonly ResultVersions $versions,
        private readonly SubmitResultAction $submit,
    ) {}

    public function handle(ResultApproved $approved): void
    {
        $segment = $approved->roundId === null ? $this->events->find($approved->eventId) : null;
        $pageant = $segment?->parentEventId === null ? null : $this->events->find($segment->parentEventId);

        if (! $pageant instanceof EventData || ! $pageant->isPageant || $pageant->officialVersionId !== null || $pageant->isLocked()) {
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

        if ($this->isAlreadySubmitted($pageant->id, $entries)) {
            return;
        }

        $this->submit->execute(ActorData::system(), new NewResultData($pageant->id, null, null, null, $entries, self::REMARKS, 0));
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    private function isAlreadySubmitted(int $pageantId, array $entries): bool
    {
        $newest = $this->versions->latestPerScope($pageantId)[0] ?? null;

        if (! $newest instanceof ResultVersionData || ! $newest->state->isAwaitingReview()) {
            return false;
        }

        return $this->lines($newest->entries) === $this->lines($entries);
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
