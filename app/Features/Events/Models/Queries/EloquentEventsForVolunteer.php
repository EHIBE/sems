<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\AssignedRoundData;
use App\Features\Events\DTOs\AssignedScopesData;
use App\Features\Events\DTOs\AssignedSideData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchupSideData;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Events\DTOs\VolunteerAssignmentData;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Enums\VolunteerBucket;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\VolunteerAssignment;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class EloquentEventsForVolunteer implements EventsForVolunteer
{
    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private EventCatalog $catalog,
        private CategoryList $categories,
        private VenueList $venues,
        private Clock $clock,
        private Repository $config,
        private CurrentEdition $editions,
        private RoundSchedule $rounds,
        private EventSpans $spans,
    ) {}

    public function assignments(int $userId, ?VolunteerBucket $bucket = null): array
    {
        $scopes = $this->scopesByEvent($userId);

        if ($scopes === []) {
            return [];
        }

        $eventIds = array_keys($scopes);

        $events = Event::query()
            ->whereIn('id', $eventIds)
            ->get(['id', 'edition_id', 'category_id', 'name', 'locked_at']);

        $sessionsByEvent = $this->sessionsByEvent($eventIds);
        $roundsByEvent = $this->rounds->forEvents($eventIds);
        $teamCodes = $this->teamCodes($eventIds);
        $spans = $this->spans->forEvents($eventIds);
        $rehearsalEditions = $this->rehearsalEditionIds();

        $categoryNames = $this->categoryNames();
        $venueNames = $this->venueNames();
        $now = $this->clock->now();
        $today = $now->setTimezone($this->timezone());
        $todayStart = $today->startOfDay()->utc();
        $todayEnd = $today->endOfDay()->utc();

        $assignments = [];

        foreach ($events as $event) {
            $eventRounds = $roundsByEvent[$event->id] ?? [];
            $wholeEventSlots = [...$this->sessionSlots($sessionsByEvent[$event->id] ?? []), ...$this->roundSlots($eventRounds)];
            $isWholeEvent = array_key_exists(0, $scopes[$event->id])
                && (! $bucket instanceof VolunteerBucket || $this->bucketOf($event, $wholeEventSlots, $todayStart, $todayEnd, $now) === $bucket);

            $rounds = [];

            foreach ($eventRounds as $round) {
                if (! isset($scopes[$event->id][$round->id])) {
                    continue;
                }

                if ($bucket instanceof VolunteerBucket && $this->bucketOf($event, $this->roundSlots([$round]), $todayStart, $todayEnd, $now) !== $bucket) {
                    continue;
                }

                $rounds[] = $this->assignedRound($round, $event->name, $scopes[$event->id][$round->id], $venueNames, $teamCodes);
            }

            if (! $isWholeEvent && $rounds === []) {
                continue;
            }

            $next = $this->nextSlot($isWholeEvent ? $wholeEventSlots : $this->roundSlots(array_values(array_filter($eventRounds, static fn (ScheduledRoundData $round): bool => isset($scopes[$event->id][$round->id])))), $todayStart, $now);

            $assignments[] = new VolunteerAssignmentData(
                eventId: $event->id,
                eventName: $event->name,
                categoryName: $categoryNames[$event->category_id] ?? '',
                isPrimary: $scopes[$event->id][0] ?? in_array(true, $scopes[$event->id], true),
                nextStartsAt: $next['startsAt'] ?? null,
                venueName: ($next['venueId'] ?? null) === null ? null : ($venueNames[$next['venueId']] ?? null),
                isLocked: $event->isLocked(),
                editionIsRehearsal: isset($rehearsalEditions[$event->edition_id]),
                isWholeEvent: $isWholeEvent,
                rounds: $rounds,
                days: ($spans[$event->id] ?? null)?->label($this->timezone()),
            );
        }

        usort(
            $assignments,
            static fn (VolunteerAssignmentData $left, VolunteerAssignmentData $right): int => [
                $left->nextStartsAt?->getTimestamp() ?? PHP_INT_MAX,
                $left->eventName,
                $left->eventId,
            ] <=> [
                $right->nextStartsAt?->getTimestamp() ?? PHP_INT_MAX,
                $right->eventName,
                $right->eventId,
            ],
        );

        return $assignments;
    }

    public function assignedRounds(int $userId): array
    {
        $scopes = $this->scopesByEvent($userId);
        $roundIds = [];

        foreach ($scopes as $eventScopes) {
            foreach (array_keys($eventScopes) as $roundId) {
                if ($roundId !== 0) {
                    $roundIds[] = $roundId;
                }
            }
        }

        if ($roundIds === []) {
            return [];
        }

        $rounds = $this->rounds->findMany($roundIds);
        $eventIds = array_values(array_unique(array_map(static fn (ScheduledRoundData $round): int => $round->eventId, $rounds)));
        $eventNames = Event::query()->whereKey($eventIds)->pluck('name', 'id')->all();
        $teamCodes = $this->teamCodes($eventIds);
        $venueNames = $this->venueNames();
        $assigned = [];

        foreach ($rounds as $round) {
            $eventName = $eventNames[$round->eventId] ?? null;

            if (is_string($eventName)) {
                $assigned[] = $this->assignedRound($round, $eventName, $scopes[$round->eventId][$round->id] ?? false, $venueNames, $teamCodes);
            }
        }

        usort(
            $assigned,
            static fn (AssignedRoundData $left, AssignedRoundData $right): int => [$left->startsAt?->getTimestamp() ?? PHP_INT_MAX, $left->eventName, $left->sequence]
                <=> [$right->startsAt?->getTimestamp() ?? PHP_INT_MAX, $right->eventName, $right->sequence],
        );

        return $assigned;
    }

    public function find(int $userId, int $eventId): ?VolunteerEventData
    {
        if (! $this->isAssigned($userId, $eventId)) {
            return null;
        }

        $event = $this->catalog->find($eventId);

        if (! $event instanceof EventData) {
            return null;
        }

        return new VolunteerEventData(
            event: $event,
            sessions: $this->catalog->sessions($eventId),
            entries: $this->catalog->entries($eventId),
            pointsTable: $this->catalog->pointsTable($eventId),
        );
    }

    public function isAssigned(int $userId, int $eventId): bool
    {
        return VolunteerAssignment::query()
            ->where('user_id', $userId)
            ->where('event_id', $eventId)
            ->whereHas('event')
            ->exists();
    }

    public function assignedScopes(int $userId, int $eventId): AssignedScopesData
    {
        $wholeEvent = false;
        $roundIds = [];

        $rows = VolunteerAssignment::query()
            ->where('user_id', $userId)
            ->where('event_id', $eventId)
            ->whereHas('event')
            ->orderBy('round_id')
            ->get(['id', 'event_id', 'round_id']);

        foreach ($rows as $assignment) {
            if ($assignment->round_id === null) {
                $wholeEvent = true;

                continue;
            }

            $roundIds[] = $assignment->round_id;
        }

        return new AssignedScopesData($wholeEvent, $roundIds);
    }

    public function assignedUserIds(int $eventId): array
    {
        return array_values(VolunteerAssignment::query()
            ->where('event_id', $eventId)
            ->whereHas('event')
            ->orderBy('user_id')
            ->distinct()
            ->pluck('user_id')
            ->map(static fn (mixed $userId): int => is_numeric($userId) ? (int) $userId : 0)
            ->all());
    }

    /**
     * @param  array<int, string>  $venueNames
     * @param  array<int, string>  $teamCodes
     */
    private function assignedRound(ScheduledRoundData $round, string $eventName, bool $isPrimary, array $venueNames, array $teamCodes): AssignedRoundData
    {
        return new AssignedRoundData(
            id: $round->id,
            eventId: $round->eventId,
            eventName: $eventName,
            name: $round->name,
            sequence: $round->sequence,
            isMatch: $round->isMatch,
            isPrimary: $isPrimary,
            startsAt: $round->startsAt,
            endsAt: $round->endsAt,
            dayNumber: $round->dayNumber,
            venueName: $round->venueId === null ? null : ($venueNames[$round->venueId] ?? null),
            officialVersionId: $round->officialVersionId,
            sides: array_map(
                static fn (MatchupSideData $side): AssignedSideData => new AssignedSideData(
                    $side->side,
                    $side->eventEntryId,
                    $side->eventEntryId === null ? null : ($teamCodes[$side->eventEntryId] ?? null),
                    ($side->eventEntryId === null ? null : ($teamCodes[$side->eventEntryId] ?? null)) ?? $side->placeholder ?? 'To be decided',
                ),
                $round->sides,
            ),
        );
    }

    /**
     * @return array<int, array<int, bool>> The primary flag of each assigned scope, keyed by event id and round id (0 for the whole event)
     */
    private function scopesByEvent(int $userId): array
    {
        $scopes = [];

        $rows = VolunteerAssignment::query()
            ->where('user_id', $userId)
            ->get(['id', 'event_id', 'round_id', 'user_id', 'is_primary']);

        foreach ($rows as $row) {
            $scopes[$row->event_id][$row->round_id ?? 0] = $row->is_primary;
        }

        return $scopes;
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, string> Team codes keyed by event entry id
     */
    private function teamCodes(array $eventIds): array
    {
        $codes = [];

        foreach ($this->catalog->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                $codes[$entry->id] = $entry->teamCode;
            }
        }

        return $codes;
    }

    /**
     * @return array<int, true>
     */
    private function rehearsalEditionIds(): array
    {
        $ids = [];

        foreach ($this->editions->all() as $edition) {
            if ($edition->isRehearsal()) {
                $ids[$edition->id] = true;
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, array<int, EventSession>>
     */
    private function sessionsByEvent(array $eventIds): array
    {
        $grouped = [];

        $sessions = EventSession::query()
            ->whereIn('event_id', $eventIds)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get(['id', 'event_id', 'venue_id', 'starts_at', 'ends_at']);

        foreach ($sessions as $session) {
            $grouped[$session->event_id][] = $session;
        }

        return $grouped;
    }

    /**
     * @param  array<int, EventSession>  $sessions
     * @return list<array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}>
     */
    private function sessionSlots(array $sessions): array
    {
        $slots = [];

        foreach ($sessions as $session) {
            $slots[] = ['startsAt' => $session->starts_at, 'endsAt' => $session->ends_at, 'venueId' => $session->venue_id];
        }

        return $slots;
    }

    /**
     * @param  array<int, ScheduledRoundData>  $rounds
     * @return list<array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}>
     */
    private function roundSlots(array $rounds): array
    {
        $slots = [];

        foreach ($rounds as $round) {
            if ($round->startsAt instanceof CarbonImmutable) {
                $slots[] = ['startsAt' => $round->startsAt, 'endsAt' => $round->endsAt, 'venueId' => $round->venueId];
            }
        }

        return $slots;
    }

    /**
     * @param  list<array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}>  $slots
     */
    private function bucketOf(Event $event, array $slots, CarbonImmutable $todayStart, CarbonImmutable $todayEnd, CarbonImmutable $now): VolunteerBucket
    {
        if ($event->isLocked()) {
            return VolunteerBucket::Finished;
        }

        if ($slots === []) {
            return VolunteerBucket::Upcoming;
        }

        foreach ($slots as $slot) {
            if ($this->isHappeningToday($slot, $todayStart, $todayEnd, $now)) {
                return VolunteerBucket::Today;
            }
        }

        foreach ($slots as $slot) {
            if ($slot['startsAt']->greaterThan($todayEnd)) {
                return VolunteerBucket::Upcoming;
            }
        }

        return VolunteerBucket::Finished;
    }

    /**
     * @param  array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}  $slot
     */
    private function isHappeningToday(array $slot, CarbonImmutable $todayStart, CarbonImmutable $todayEnd, CarbonImmutable $now): bool
    {
        if ($slot['startsAt']->between($todayStart, $todayEnd)) {
            return true;
        }

        return $slot['startsAt']->lessThan($todayStart)
            && $slot['endsAt'] instanceof CarbonImmutable
            && $slot['endsAt']->greaterThan($now);
    }

    /**
     * @param  list<array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}>  $slots
     * @return array{startsAt: CarbonImmutable, endsAt: CarbonImmutable|null, venueId: int|null}|null
     */
    private function nextSlot(array $slots, CarbonImmutable $todayStart, CarbonImmutable $now): ?array
    {
        $next = null;

        foreach ($slots as $slot) {
            $isOpen = $slot['startsAt']->greaterThanOrEqualTo($todayStart)
                || ($slot['endsAt'] instanceof CarbonImmutable && $slot['endsAt']->greaterThan($now));

            if ($isOpen && ($next === null || $slot['startsAt']->lessThan($next['startsAt']))) {
                $next = $slot;
            }
        }

        return $next;
    }

    private function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }

    /**
     * @return array<int, string>
     */
    private function categoryNames(): array
    {
        $names = [];

        foreach ($this->categories->all() as $category) {
            $names[$category->id] = $category->name;
        }

        return $names;
    }

    /**
     * @return array<int, string>
     */
    private function venueNames(): array
    {
        $names = [];

        foreach ($this->venues->all() as $venue) {
            $names[$venue->id] = $venue->name;
        }

        return $names;
    }
}
