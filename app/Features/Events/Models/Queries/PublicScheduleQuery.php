<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Models\ScheduleChange;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class PublicScheduleQuery
{
    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $catalog,
        private Repository $config,
    ) {}

    public function forPublicEdition(): ?PublicScheduleData
    {
        $edition = $this->editions->publicCandidates()[0] ?? null;

        if (! $edition instanceof EditionData) {
            return null;
        }

        $events = [];

        foreach ($this->catalog->forEdition($edition->id) as $event) {
            $events[$event->id] = $event;
        }

        $eventIds = array_keys($events);
        $entries = $this->catalog->entriesForEvents($eventIds);
        $sessions = [];
        $teams = [];

        foreach ($this->catalog->sessionsForEvents($eventIds) as $eventId => $eventSessions) {
            $codes = [];

            foreach ($entries[$eventId] ?? [] as $entry) {
                $teams[$entry->teamCode] ??= $entry;
                $codes[$entry->teamCode] = $entry->teamCode;
            }

            foreach ($eventSessions as $session) {
                $sessions[] = [$session, $events[$eventId], array_values($codes)];
            }
        }

        ksort($teams, SORT_STRING);

        return new PublicScheduleData(
            editionName: $edition->name,
            editionYear: $edition->year,
            isFinal: $edition->status === EditionStatus::Closed,
            teams: array_values($teams),
            sessions: $this->publicSessions($sessions, CarbonImmutable::parse($edition->startsOn->toDateString(), $this->timezone())->utc()),
        );
    }

    /**
     * @param  list<array{SessionData, EventData, list<string>}>  $rows
     * @return list<PublicSessionData>
     */
    private function publicSessions(array $rows, CarbonImmutable $editionStart): array
    {
        usort($rows, static fn (array $left, array $right): int => [$left[0]->startsAt->getTimestamp(), $left[1]->name, $left[0]->id] <=> [$right[0]->startsAt->getTimestamp(), $right[1]->name, $right[0]->id]);

        $rescheduledAt = $this->lastChanges(array_map(static fn (array $row): int => $row[0]->id, $rows), $editionStart);

        return array_map(static fn (array $row): PublicSessionData => new PublicSessionData(
            startsAt: $row[0]->startsAt,
            endsAt: $row[0]->endsAt,
            label: $row[0]->label,
            dayNumber: $row[0]->dayNumber === null ? null : (float) $row[0]->dayNumber,
            venueName: $row[0]->venueName,
            eventName: $row[1]->name,
            categoryName: $row[1]->categoryName,
            isScored: $row[1]->isScored,
            teamCodes: $row[2],
            rescheduledAt: $rescheduledAt[$row[0]->id] ?? null,
        ), $rows);
    }

    /**
     * @param  list<int>  $sessionIds
     * @return array<int, CarbonImmutable>
     */
    private function lastChanges(array $sessionIds, CarbonImmutable $editionStart): array
    {
        if ($sessionIds === []) {
            return [];
        }

        $changes = [];

        $rows = ScheduleChange::query()
            ->whereIn('event_session_id', $sessionIds)
            ->where('created_at', '>=', $editionStart)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'event_session_id', 'created_at']);

        foreach ($rows as $row) {
            $changes[$row->event_session_id] = $row->created_at;
        }

        return $changes;
    }

    private function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }
}
