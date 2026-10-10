<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\UnlockRequestRow;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Shared\Authorization\ActorData;

final readonly class UnlockRequestBoard
{
    private const int LIMIT = 500;

    public function __construct(
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private ActorLookup $actors,
    ) {}

    /**
     * @return list<UnlockRequestRow> The requests of the judged events of the current edition, waiting ones first, then the newest
     */
    public function rows(): array
    {
        $events = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->isJudged) {
                $events[$event->id] = $event;
            }
        }

        $seats = $this->seats(array_keys($events));
        $requests = $this->requests(array_keys($seats));

        if ($requests === []) {
            return [];
        }

        $handles = $this->handles(array_values(array_map(static fn (array $seat): int => $seat['judge_id'], $seats)));
        $roundNames = $this->roundNames(array_values(array_unique(array_map(static fn (array $seat): int => $seat['event_id'], $seats))));
        $people = $this->people($requests);
        $rows = [];

        foreach ($requests as $request) {
            $seat = $seats[$request->judge_assignment_id] ?? null;
            $event = $seat === null ? null : ($events[$seat['event_id']] ?? null);

            if ($seat === null || ! $event instanceof EventData) {
                continue;
            }

            $rows[] = new UnlockRequestRow(
                $request->id,
                $request->created_at,
                $event->id,
                $event->name,
                $request->round_id,
                $roundNames[$request->round_id] ?? 'Round #'.$request->round_id,
                $request->judge_assignment_id,
                $handles[$seat['judge_id']] ?? 'Unknown judge',
                $this->personName($people, $request->requested_by),
                $request->reason,
                $request->status,
                $request->answered_by === null ? null : $this->personName($people, $request->answered_by),
                $request->answered_at,
                $request->answer_reason,
            );
        }

        usort($rows, static fn (UnlockRequestRow $left, UnlockRequestRow $right): int => [$left->status === UnlockRequestStatus::Pending ? 0 : 1, $right->requestedAt->getTimestamp(), $right->id] <=> [$right->status === UnlockRequestStatus::Pending ? 0 : 1, $left->requestedAt->getTimestamp(), $left->id]);

        return $rows;
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, array{event_id: int, judge_id: int}> Keyed by assignment id
     */
    private function seats(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $eventBySetup = [];

        foreach (JudgingSetup::query()->whereIn('event_id', $eventIds)->get(['id', 'event_id']) as $setup) {
            $eventBySetup[$setup->id] = $setup->event_id;
        }

        if ($eventBySetup === []) {
            return [];
        }

        $seats = [];

        foreach (JudgeAssignment::query()->whereIn('judging_setup_id', array_keys($eventBySetup))->get(['id', 'judging_setup_id', 'judge_id']) as $assignment) {
            $seats[$assignment->id] = ['event_id' => $eventBySetup[$assignment->judging_setup_id], 'judge_id' => $assignment->judge_id];
        }

        return $seats;
    }

    /**
     * @param  list<int>  $assignmentIds
     * @return list<UnlockRequest>
     */
    private function requests(array $assignmentIds): array
    {
        if ($assignmentIds === []) {
            return [];
        }

        return array_values(UnlockRequest::query()
            ->whereIn('judge_assignment_id', $assignmentIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->all());
    }

    /**
     * @param  list<int>  $judgeIds
     * @return array<int, string>
     */
    private function handles(array $judgeIds): array
    {
        $handles = [];

        foreach (Judge::query()->whereIn('id', $judgeIds)->get(['id', 'handle']) as $judge) {
            $handles[$judge->id] = $judge->handle;
        }

        return $handles;
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, string>
     */
    private function roundNames(array $eventIds): array
    {
        $names = [];

        foreach ($eventIds as $eventId) {
            foreach ($this->rounds->forEvent($eventId) as $round) {
                $names[$round->id] = $round->name;
            }
        }

        return $names;
    }

    /**
     * @param  list<UnlockRequest>  $requests
     * @return array<int, ActorData>
     */
    private function people(array $requests): array
    {
        $ids = [];

        foreach ($requests as $request) {
            $ids[] = $request->requested_by;

            if ($request->answered_by !== null) {
                $ids[] = $request->answered_by;
            }
        }

        return $this->actors->byIds(array_values(array_unique($ids)));
    }

    /**
     * @param  array<int, ActorData>  $people
     */
    private function personName(array $people, int $userId): string
    {
        return $people[$userId]->name ?? 'Unknown user';
    }
}
