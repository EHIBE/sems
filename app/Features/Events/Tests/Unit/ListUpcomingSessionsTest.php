<?php

declare(strict_types=1);

use App\Features\Events\Actions\Engines\ListUpcomingSessions;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use Carbon\CarbonImmutable;

function upcomingSession(string $event, string $startsAt, ?string $endsAt, bool $isOpenToPublic = true): PublicSessionData
{
    return new PublicSessionData(
        startsAt: CarbonImmutable::parse($startsAt, 'UTC'),
        endsAt: $endsAt === null ? null : CarbonImmutable::parse($endsAt, 'UTC'),
        label: null,
        dayNumber: 1.0,
        venueName: null,
        eventName: $event,
        categoryName: 'Sports',
        isScored: true,
        teamCodes: [],
        isMatchup: false,
        rescheduledAt: null,
        isOpenToPublic: $isOpenToPublic,
    );
}

/**
 * @param  list<PublicSessionData>  $sessions
 * @return list<string>
 */
function upcomingNames(array $sessions, int $limit = 6): array
{
    $schedule = new PublicScheduleData('NDDU Intramurals 2026', 2026, false, [], $sessions);

    return array_map(
        static fn (PublicSessionData $session): string => $session->eventName,
        (new ListUpcomingSessions)->execute($schedule, CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'), $limit),
    );
}

it('keeps the sessions under way and to come, soonest first, and drops the ended ones', function (): void {
    expect(upcomingNames([
        upcomingSession('Chess', '2026-12-14 10:00:00', '2026-12-14 11:00:00'),
        upcomingSession('Ended', '2026-12-14 06:00:00', '2026-12-14 07:59:59'),
        upcomingSession('Ends now', '2026-12-14 07:00:00', '2026-12-14 08:00:00'),
        upcomingSession('Basketball', '2026-12-14 07:30:00', '2026-12-14 09:00:00'),
        upcomingSession('Overnight vigil', '2026-12-14 15:00:00', '2026-12-15 01:00:00'),
        upcomingSession('Closed rehearsal', '2026-12-14 12:00:00', null, isOpenToPublic: false),
    ]))->toBe(['Basketball', 'Chess', 'Closed rehearsal', 'Overnight vigil']);
});

it('treats a session without an end as ended once it starts', function (): void {
    expect(upcomingNames([
        upcomingSession('Started', '2026-12-14 07:59:00', null),
        upcomingSession('Later', '2026-12-14 08:01:00', null),
    ]))->toBe(['Later']);
});

it('stops at the limit and gives an empty list for an empty schedule or a limit of zero', function (): void {
    $sessions = array_map(static fn (int $hour): PublicSessionData => upcomingSession('Event '.$hour, sprintf('2026-12-14 %02d:00:00', $hour), null), range(9, 18));

    expect(upcomingNames($sessions, 3))->toBe(['Event 9', 'Event 10', 'Event 11'])
        ->and(upcomingNames([]))->toBe([])
        ->and(upcomingNames($sessions, 0))->toBe([]);
});
