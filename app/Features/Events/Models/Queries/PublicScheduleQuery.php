<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\ScheduleChange;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class PublicScheduleQuery implements PublicSchedule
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
        $sessionsByEvent = $this->catalog->sessionsForEvents($eventIds);
        $playing = $this->playingEntries(array_merge([], ...array_map(
            static fn (array $eventSessions): array => array_map(static fn (SessionData $session): int => $session->id, array_values($eventSessions)),
            array_values($sessionsByEvent),
        )));
        $sessions = [];
        $teams = [];

        foreach ($sessionsByEvent as $eventId => $eventSessions) {
            $codes = [];

            foreach ($entries[$eventId] ?? [] as $entry) {
                $teams[$entry->teamCode] ??= $entry;
                $codes[$entry->id] = $entry->teamCode;
            }

            foreach ($eventSessions as $session) {
                $matchup = array_values(array_unique(array_filter(array_map(
                    static fn (int $entryId): ?string => $codes[$entryId] ?? null,
                    $playing[$session->id] ?? [],
                ), static fn (?string $code): bool => $code !== null)));

                $sessions[] = [$session, $events[$eventId], $matchup === [] ? array_values(array_unique($codes)) : $matchup, $matchup !== []];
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
     * @param  list<array{SessionData, EventData, list<string>, bool}>  $rows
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
            isMatchup: $row[3],
            rescheduledAt: $rescheduledAt[$row[0]->id] ?? null,
        ), $rows);
    }

    /**
     * @param  list<int>  $sessionIds
     * @return array<int, list<int>> The entry ids that play in each session, in the order they were linked, keyed by session id
     */
    private function playingEntries(array $sessionIds): array
    {
        if ($sessionIds === []) {
            return [];
        }

        $playing = [];

        $rows = EventEntry::query()
            ->join('event_session_entries', 'event_session_entries.event_entry_id', '=', 'event_entries.id')
            ->whereIn('event_session_entries.event_session_id', $sessionIds)
            ->orderBy('event_session_entries.id')
            ->get(['event_entries.id', 'event_session_entries.event_session_id']);

        foreach ($rows as $row) {
            $sessionId = $row->getAttribute('event_session_id');

            if (is_numeric($sessionId)) {
                $playing[(int) $sessionId][] = $row->id;
            }
        }

        return $playing;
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
