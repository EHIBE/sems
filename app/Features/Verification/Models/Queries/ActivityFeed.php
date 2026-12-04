<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Verification\DTOs\ActivityRowData;
use App\Features\Verification\DTOs\DecisionFeedRowData;
use App\Features\Verification\Enums\VerificationDecision;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class ActivityFeed
{
    public const string FINAL_RANKING = 'Final ranking';

    public function __construct(
        private Decisions $decisions,
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private ActorLookup $actors,
    ) {}

    /**
     * @param  list<VerificationDecision>  $only  Keeps these kinds of decision, every kind when empty
     * @return LengthAwarePaginator<int, ActivityRowData> What the tabulators decided in the current edition, newest first
     */
    public function page(int $page, int $perPage, array $only = []): LengthAwarePaginator
    {
        $events = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            $events[$event->id] = $event;
        }

        $feed = $this->decisions->feed(array_keys($events), $page, $perPage, $only);
        $rows = array_values($feed->items());
        $names = $this->namesOf($rows);
        $roundNames = $this->roundNamesOf($rows);
        $activity = [];

        foreach ($rows as $row) {
            $event = $events[$row->eventId] ?? null;

            $activity[$row->decisionId] = new ActivityRowData(
                decisionId: $row->decisionId,
                resultVersionId: $row->resultVersionId,
                decidedAt: $row->createdAt,
                eventName: $event instanceof EventData ? $event->name : 'Event #'.$row->eventId,
                scopeLabel: $row->roundId === null ? self::FINAL_RANKING : ($roundNames[$row->roundId] ?? 'Round #'.$row->roundId),
                versionNumber: $row->versionNumber,
                decision: $row->decision,
                fromState: $row->fromState,
                toState: $row->toState,
                decidedBy: $row->decidedBy === null ? 'System' : ($names[$row->decidedBy] ?? 'User #'.$row->decidedBy),
                reason: $row->reason,
            );
        }

        return new LengthAwarePaginator($activity, $feed->total(), $feed->perPage(), $feed->currentPage());
    }

    /**
     * @param  list<DecisionFeedRowData>  $rows
     * @return array<int, string>
     */
    private function namesOf(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            if ($row->decidedBy !== null) {
                $ids[$row->decidedBy] = $row->decidedBy;
            }
        }

        $names = [];

        foreach ($this->actors->byIds(array_values($ids)) as $id => $actor) {
            $names[$id] = $actor->name;
        }

        return $names;
    }

    /**
     * @param  list<DecisionFeedRowData>  $rows
     * @return array<int, string>
     */
    private function roundNamesOf(array $rows): array
    {
        $eventIds = [];

        foreach ($rows as $row) {
            if ($row->roundId !== null) {
                $eventIds[$row->eventId] = $row->eventId;
            }
        }

        $names = [];

        foreach ($this->rounds->forEvents(array_values($eventIds)) as $rounds) {
            foreach ($rounds as $round) {
                $names[$round->id] = $round->name;
            }
        }

        return $names;
    }
}
