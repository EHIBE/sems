<?php

declare(strict_types=1);

namespace App\Features\Verification\Listeners;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Events\ResultApproved;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SubmitBracketRanking implements ShouldQueue
{
    public const string REMARKS = 'Built from the approved matches of the bracket.';

    public int $tries = 3;

    public function __construct(
        private readonly EventCatalog $events,
        private readonly BracketView $brackets,
        private readonly ResultVersions $versions,
        private readonly SubmitResultAction $submit,
    ) {}

    public function handle(ResultApproved $approved): void
    {
        $event = $approved->roundId === null ? null : $this->events->find($approved->eventId);

        if (! $event instanceof EventData || ! $event->competitionFormat->isGenerated() || $event->officialVersionId !== null || $event->isLocked()) {
            return;
        }

        $places = $this->brackets->forEvent($event->id)->places;

        if ($places === [] || $this->isAlreadySubmitted($event->id, $places)) {
            return;
        }

        $entries = [];

        foreach ($places as $entryId => $place) {
            $entries[] = new ResultEntryData($entryId, EntryStatus::Competing, $place, null);
        }

        $this->submit->execute(ActorData::system(), new NewResultData($event->id, null, null, null, $entries, self::REMARKS, 0));
    }

    /**
     * @param  array<int, int>  $places
     */
    private function isAlreadySubmitted(int $eventId, array $places): bool
    {
        $newest = $this->versions->latestPerScope($eventId)[0] ?? null;

        if (! $newest instanceof ResultVersionData || ! $newest->state->isAwaitingReview()) {
            return false;
        }

        $submitted = [];

        foreach ($newest->entries as $entry) {
            $submitted[$entry->eventEntryId] = $entry->rank;
        }

        ksort($submitted);
        ksort($places);

        return $submitted === $places;
    }
}
