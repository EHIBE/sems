<?php

declare(strict_types=1);

use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\Enums\DayStatus;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\StandingsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\DB;

function scheduleWorldRound(int $eventId, string $startsAt, string $endsAt, string $day): void
{
    RoundFactory::new()->forEvent($eventId)->scheduled(CarbonImmutable::parse($startsAt, 'UTC'), CarbonImmutable::parse($endsAt, 'UTC'), $day)->createOne();
}

/**
 * @return array<string, array{0: int, 1: int|null}>
 */
function dayQueryRows(DayPointsData $data): array
{
    $rows = [];

    foreach ($data->rows as $row) {
        $rows[$row->teamCode] = [$row->dayTenths, $row->projectedDayTenths];
    }

    return $rows;
}

it('reads the day points from the stored standings and the schedule in a fixed number of queries', function (): void {
    FrozenClock::at('2026-12-14 12:00:00');
    $world = StandingsWorld::forPages();

    foreach ([StandingsWorld::BASKETBALL, StandingsWorld::VOLLEYBALL, StandingsWorld::CHESS] as $eventId) {
        EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $eventId]);
    }

    scheduleWorldRound(StandingsWorld::BASKETBALL, '2026-12-14 01:00:00', '2026-12-14 02:00:00', '1');
    scheduleWorldRound(StandingsWorld::VOLLEYBALL, '2026-12-14 03:00:00', '2026-12-14 04:00:00', '1');
    scheduleWorldRound(StandingsWorld::CHESS, '2026-12-15 01:00:00', '2026-12-15 02:00:00', '2');

    DB::enableQueryLog();
    $today = app(DayPointsQuery::class)->forEdition($world->editionId);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $tomorrow = app(DayPointsQuery::class)->forEdition($world->editionId, '2026-12-15');

    expect($today->day)->toBe('2026-12-14')
        ->and($today->status)->toBe(DayStatus::Final)
        ->and($today->finalAt?->toDateTimeString())->toBe('2026-12-14 12:00:00')
        ->and(dayQueryRows($today)['BC'])->toBe([170, 170])
        ->and($tomorrow->status)->toBe(DayStatus::Provisional)
        ->and($tomorrow->openEvents)->toBe(['Chess'])
        ->and(dayQueryRows($tomorrow)['BC'])->toBe([0, 100])
        ->and($queries)->toBeLessThanOrEqual(4);
});

it('returns an empty report for an edition with nothing scheduled or computed', function (): void {
    $world = StandingsWorld::standard();

    $data = app(DayPointsQuery::class)->forEdition($world->editionId);

    expect($data->day)->toBeNull()
        ->and($data->rows)->toBe([])
        ->and($data->unscheduledEvents)->toBe(['Basketball', 'Chess', 'Volleyball']);
});
