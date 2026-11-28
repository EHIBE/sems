<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\AssignedScopesData;
use App\Features\Events\DTOs\EventData;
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
    ) {}

    public function assignments(int $userId, ?VolunteerBucket $bucket = null): array
    {
        $primaryByEvent = $this->primaryFlags($userId);

        if ($primaryByEvent === []) {
            return [];
        }

        $events = Event::query()
            ->whereIn('id', array_keys($primaryByEvent))
            ->get(['id', 'edition_id', 'category_id', 'name', 'locked_at']);

        $sessionsByEvent = $this->sessionsByEvent(array_keys($primaryByEvent));
        $rehearsalEditions = $this->rehearsalEditionIds();

        $categoryNames = $this->categoryNames();
        $venueNames = $this->venueNames();
        $now = $this->clock->now();
        $today = $now->setTimezone($this->timezone());
        $todayStart = $today->startOfDay()->utc();
        $todayEnd = $today->endOfDay()->utc();

        $assignments = [];

        foreach ($events as $event) {
            $sessions = $sessionsByEvent[$event->id] ?? [];

            if ($bucket instanceof VolunteerBucket && $this->bucketOf($event, $sessions, $todayStart, $todayEnd, $now) !== $bucket) {
                continue;
            }

            $next = $this->nextSession($sessions, $todayStart, $now);

            $assignments[] = new VolunteerAssignmentData(
                eventId: $event->id,
                eventName: $event->name,
                categoryName: $categoryNames[$event->category_id] ?? '',
                isPrimary: $primaryByEvent[$event->id],
                nextStartsAt: $next?->starts_at,
                venueName: $next?->venue_id === null ? null : ($venueNames[$next->venue_id] ?? null),
                isLocked: $event->isLocked(),
                editionIsRehearsal: isset($rehearsalEditions[$event->edition_id]),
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
            ->get(['user_id'])
            ->map(fn (VolunteerAssignment $assignment): int => $assignment->user_id)
            ->all());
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
     * @return array<int, bool>
     */
    private function primaryFlags(int $userId): array
    {
        $flags = [];

        $rows = VolunteerAssignment::query()
            ->where('user_id', $userId)
            ->get(['id', 'event_id', 'user_id', 'is_primary']);

        foreach ($rows as $row) {
            $flags[$row->event_id] = $row->is_primary;
        }

        return $flags;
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
     */
    private function bucketOf(Event $event, array $sessions, CarbonImmutable $todayStart, CarbonImmutable $todayEnd, CarbonImmutable $now): VolunteerBucket
    {
        if ($event->isLocked()) {
            return VolunteerBucket::Finished;
        }

        if ($sessions === []) {
            return VolunteerBucket::Upcoming;
        }

        foreach ($sessions as $session) {
            if ($this->isHappeningToday($session, $todayStart, $todayEnd, $now)) {
                return VolunteerBucket::Today;
            }
        }

        foreach ($sessions as $session) {
            if ($session->starts_at->greaterThan($todayEnd)) {
                return VolunteerBucket::Upcoming;
            }
        }

        return VolunteerBucket::Finished;
    }

    private function isHappeningToday(EventSession $session, CarbonImmutable $todayStart, CarbonImmutable $todayEnd, CarbonImmutable $now): bool
    {
        if ($session->starts_at->between($todayStart, $todayEnd)) {
            return true;
        }

        return $session->starts_at->lessThan($todayStart)
            && $session->ends_at instanceof CarbonImmutable
            && $session->ends_at->greaterThan($now);
    }

    /**
     * @param  array<int, EventSession>  $sessions
     */
    private function nextSession(array $sessions, CarbonImmutable $todayStart, CarbonImmutable $now): ?EventSession
    {
        foreach ($sessions as $session) {
            if ($session->starts_at->greaterThanOrEqualTo($todayStart)) {
                return $session;
            }

            if ($session->ends_at instanceof CarbonImmutable && $session->ends_at->greaterThan($now)) {
                return $session;
            }
        }

        return null;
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
