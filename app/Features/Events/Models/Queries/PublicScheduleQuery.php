<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\VenueList;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\DTOs\MatchupSideData;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Events\DTOs\ScheduledRoundData;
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
        private RoundSchedule $rounds,
        private VenueList $venueList,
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

        $roundRows = $this->roundRows($events, $entries, $teams);
        $venueNames = $roundRows === [] ? [] : $this->venueNames();

        ksort($teams, SORT_STRING);

        $days = $this->days($sessionsByEvent, $roundRows);

        return new PublicScheduleData(
            editionName: $edition->name,
            editionYear: $edition->year,
            isFinal: $edition->status === EditionStatus::Closed,
            teams: array_values($teams),
            sessions: $this->sorted([
                ...$this->publicSessions($sessions, CarbonImmutable::parse($edition->startsOn->toDateString(), $this->timezone())->utc(), $days),
                ...array_map(static fn (array $row): PublicSessionData => self::publicRound($row, $days, $venueNames), $roundRows),
            ]),
        );
    }

    /**
     * @param  array<int, EventData>  $events
     * @param  array<int, array<int, EntryData>>  $entries
     * @param  array<string, EntryData>  $teams
     * @return list<array{ScheduledRoundData, EventData, array<int, string>, CarbonImmutable, array<int, string>}>
     */
    private function roundRows(array $events, array $entries, array &$teams): array
    {
        $rows = [];

        foreach ($this->rounds->forEvents(array_keys($events)) as $eventId => $eventRounds) {
            $codes = [];
            $names = [];

            foreach ($entries[$eventId] ?? [] as $entry) {
                $teams[$entry->teamCode] ??= $entry;
                $codes[$entry->id] = $entry->teamCode;
                $names[$entry->id] = $entry->code();
            }

            foreach ($eventRounds as $round) {
                if ($round->startsAt instanceof CarbonImmutable && isset($events[$eventId])) {
                    $rows[] = [$round, $events[$eventId], $codes, $round->startsAt, $names];
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array{ScheduledRoundData, EventData, array<int, string>, CarbonImmutable, array<int, string>}  $row  The round, its event, the team codes of the event keyed by entry id, its start, and the entry names (code and label) keyed by entry id
     * @param  array<int, string>  $days
     * @param  array<int, string>  $venueNames
     */
    private static function publicRound(array $row, array $days, array $venueNames): PublicSessionData
    {
        [$round, $event, $codes, $startsAt, $names] = $row;

        $sides = array_map(
            static fn (MatchupSideData $side): array => [
                'team' => $side->eventEntryId === null ? null : ($codes[$side->eventEntryId] ?? null),
                'label' => ($side->eventEntryId === null ? null : ($names[$side->eventEntryId] ?? null)) ?? $side->placeholder ?? 'To be decided',
            ],
            $round->sides,
        );
        $known = array_values(array_filter(array_map(static fn (array $side): ?string => $side['team'], $sides), static fn (?string $code): bool => $code !== null));

        return new PublicSessionData(
            startsAt: $startsAt,
            endsAt: $round->endsAt,
            label: $round->name,
            dayNumber: $round->dayNumber === null ? null : (float) $round->dayNumber,
            venueName: $round->venueId === null ? null : ($venueNames[$round->venueId] ?? null),
            eventName: $event->name,
            categoryName: $event->categoryName,
            isScored: $event->isScored,
            teamCodes: $round->isMatch ? $known : array_values(array_unique($codes)),
            isMatchup: $round->isMatch,
            rescheduledAt: null,
            sides: $sides,
            days: $days[$event->id] ?? null,
            isOpenToPublic: $event->isOpenToPublic,
        );
    }

    /**
     * @param  array<int, array<int, SessionData>>  $sessionsByEvent
     * @param  list<array{ScheduledRoundData, EventData, array<int, string>, CarbonImmutable, array<int, string>}>  $roundRows
     * @return array<int, string> The day span label of each event, keyed by event id
     */
    private function days(array $sessionsByEvent, array $roundRows): array
    {
        $spans = [];

        foreach ($sessionsByEvent as $eventId => $eventSessions) {
            foreach ($eventSessions as $session) {
                $spans[$eventId] = EventSpanData::merge($spans[$eventId] ?? null, EventSpanData::of($session->startsAt, $session->endsAt, $session->dayNumber));
            }
        }

        foreach ($roundRows as [$round, $event, , $startsAt]) {
            $spans[$event->id] = EventSpanData::merge($spans[$event->id] ?? null, EventSpanData::of($startsAt, $round->endsAt, $round->dayNumber));
        }

        $days = [];

        foreach ($spans as $eventId => $span) {
            if ($span instanceof EventSpanData) {
                $days[$eventId] = $span->label($this->timezone());
            }
        }

        return $days;
    }

    /**
     * @param  list<PublicSessionData>  $sessions
     * @return list<PublicSessionData>
     */
    private function sorted(array $sessions): array
    {
        usort($sessions, static fn (PublicSessionData $left, PublicSessionData $right): int => [$left->startsAt->getTimestamp(), $left->eventName, $left->label ?? '']
            <=> [$right->startsAt->getTimestamp(), $right->eventName, $right->label ?? '']);

        return $sessions;
    }

    /**
     * @return array<int, string>
     */
    private function venueNames(): array
    {
        $names = [];

        foreach ($this->venueList->all() as $venue) {
            $names[$venue->id] = $venue->name;
        }

        return $names;
    }

    /**
     * @param  list<array{SessionData, EventData, list<string>, bool}>  $rows
     * @param  array<int, string>  $days
     * @return list<PublicSessionData>
     */
    private function publicSessions(array $rows, CarbonImmutable $editionStart, array $days): array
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
            days: $days[$row[1]->id] ?? null,
            isOpenToPublic: $row[1]->isOpenToPublic,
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
