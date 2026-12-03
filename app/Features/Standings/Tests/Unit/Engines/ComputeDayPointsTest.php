<?php

declare(strict_types=1);

use App\Features\Events\DTOs\EventSpanData;
use App\Features\Standings\Actions\Engines\ComputeDayPoints;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\DayOptionData;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsInput;
use App\Features\Standings\DTOs\DayPointsRowData;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DayStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Tests\Support\Scene;
use Carbon\CarbonImmutable;

/**
 * @param  array<int, StandingEventInput>  $events
 * @param  list<AdditionInput>  $additions
 * @param  list<DeductionInput>  $deductions
 */
function dayStandings(array $events, array $additions = [], StandingView $view = StandingView::Official, array $deductions = []): StandingsData
{
    $base = Scene::input($events, view: $view);
    $result = Scene::engine()->execute(new ComputeStandingsInput($view, $base->teams, $base->events, $base->rules, $base->tieDecisions, $base->scoring, $deductions, $additions));

    return new StandingsData(1, $view, CarbonImmutable::parse('2026-12-14 10:30:00', 'UTC'), 'hash', $result->rows, $result->events, $result->method);
}

function daySpan(string $endsAtUtc, ?string $dayNumber = null): EventSpanData
{
    $endsAt = CarbonImmutable::parse($endsAtUtc, 'UTC');

    return EventSpanData::of($endsAt->subHour(), $endsAt, $dayNumber);
}

/**
 * @param  array<int, EventSpanData>  $spans
 * @param  array<int, string>|null  $scored
 */
function dayPoints(?StandingsData $official, array $spans, ?string $day = null, string $now = '2026-12-15 12:00:00', ?StandingsData $projected = null, ?array $scored = null): DayPointsData
{
    $scored ??= [1 => 'Basketball', 2 => 'Chess', 3 => 'Dance'];

    return new ComputeDayPoints()->execute(new DayPointsInput($official, $projected, $scored, $spans, $day, CarbonImmutable::parse($now, 'UTC'), 'Asia/Manila'));
}

/**
 * @return array<string, array{0: int, 1: int, 2: int}> Day tenths, running tenths and rank keyed by team code
 */
function dayRows(DayPointsData $data): array
{
    $rows = [];

    foreach ($data->rows as $row) {
        $rows[$row->teamCode] = [$row->dayTenths, $row->runningTenths, $row->rank];
    }

    return $rows;
}

/**
 * @return array<int, StandingEventInput>
 */
function dayEvents(): array
{
    return [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
        Scene::event(3, [Scene::CHS => 1, Scene::SHS => 2, Scene::CEAS => 3, Scene::CEAT => 4, Scene::BC => 5]),
    ];
}

describe('day grouping', function (): void {
    it('places an event on the Manila day of its last round end, across the midnight boundary', function (): void {
        $spans = [1 => daySpan('2026-12-13 15:59:59', '1'), 2 => daySpan('2026-12-13 16:00:00', '2'), 3 => daySpan('2026-12-14 09:00:00', '2')];

        $first = dayPoints(dayStandings(dayEvents()), $spans, '2026-12-13');
        $second = dayPoints(dayStandings(dayEvents()), $spans, '2026-12-14');

        expect(array_map(static fn (DayOptionData $day): string => $day->label, $first->days))->toBe(['Day 1 · Sun 13 Dec', 'Day 2 · Mon 14 Dec'])
            ->and(dayRows($first)['BC'])->toBe([100, 100, 1])
            ->and(dayRows($second)['BC'])->toBe([100, 200, 2])
            ->and(dayRows($second)['CEAT'])->toBe([140, 220, 1])
            ->and(dayRows($second)['CHS'])->toBe([120, 140, 5]);
    });

    it('sums every day to the current total, additions on their awarded day and category deductions on their report day', function (): void {
        $additions = [new AdditionInput(1, Scene::SHS, null, '2026-12-13', 35), new AdditionInput(2, Scene::CHS, null, '2026-12-15', 10)];
        $official = dayStandings(dayEvents(), $additions, deductions: [new DeductionInput(1, null, Scene::BC, 15, 1, '2026-12-14'), new DeductionInput(2, null, Scene::CEAT, 5, 1, '2026-12-16')]);
        $spans = [1 => daySpan('2026-12-13 09:00:00'), 2 => daySpan('2026-12-14 09:00:00'), 3 => daySpan('2026-12-14 10:00:00')];

        $sums = [];

        foreach (dayPoints($official, $spans)->days as $day) {
            foreach (dayPoints($official, $spans, $day->date)->rows as $row) {
                $sums[$row->teamCode] = ($sums[$row->teamCode] ?? 0) + $row->dayTenths;
            }
        }

        $totals = [];

        foreach ($official->rows as $row) {
            $totals[$row->teamCode] = $row->totalPointsTenths;
        }

        ksort($sums);
        ksort($totals);

        expect($sums)->toBe($totals)
            ->and(dayPoints($official, $spans, '2026-12-13')->rows[0]->previousRank)->toBeNull()
            ->and(dayPoints($official, $spans, '2026-12-15')->status)->toBe(DayStatus::NoEvents)
            ->and(dayPoints($official, $spans, '2026-12-16')->status)->toBe(DayStatus::NoEvents);
    });

    it('shares a rank between tied running totals and reports the change in rank', function (): void {
        $events = [
            Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
            Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
        ];
        $data = dayPoints(dayStandings($events), [1 => daySpan('2026-12-13 09:00:00'), 2 => daySpan('2026-12-14 09:00:00')], '2026-12-14');
        $ceat = array_find($data->rows, static fn (DayPointsRowData $row): bool => $row->teamCode === 'CEAT');

        expect(dayRows($data)['BC'][2])->toBe(1)
            ->and(dayRows($data)['CEAT'][2])->toBe(1)
            ->and(dayRows($data)['CEAS'][2])->toBe(3)
            ->and($ceat?->rankChange())->toBe(1);
    });

    it('lists scored events with nothing scheduled and counts them on no day', function (): void {
        $data = dayPoints(dayStandings(dayEvents()), [1 => daySpan('2026-12-13 09:00:00'), 2 => daySpan('2026-12-13 10:00:00')]);

        expect($data->unscheduledEvents)->toBe(['Dance'])
            ->and(dayRows($data)['CHS'])->toBe([40, 40, 5]);
    });

    it('defaults to today, then the latest past day, and ignores a day outside the edition', function (): void {
        $spans = [1 => daySpan('2026-12-13 09:00:00'), 2 => daySpan('2026-12-14 09:00:00'), 3 => daySpan('2026-12-16 09:00:00')];

        expect(dayPoints(dayStandings(dayEvents()), $spans, now: '2026-12-14 01:00:00')->day)->toBe('2026-12-14')
            ->and(dayPoints(dayStandings(dayEvents()), $spans, now: '2026-12-15 01:00:00')->day)->toBe('2026-12-14')
            ->and(dayPoints(dayStandings(dayEvents()), $spans, now: '2026-12-01 01:00:00')->day)->toBe('2026-12-13')
            ->and(dayPoints(dayStandings(dayEvents()), $spans, '2027-01-01', now: '2026-12-15 01:00:00')->day)->toBe('2026-12-14');
    });
});

describe('day final rule', function (): void {
    it('is final once every event of the day is official and its last round ended', function (): void {
        $data = dayPoints(dayStandings(dayEvents()), [1 => daySpan('2026-12-14 09:00:00'), 2 => daySpan('2026-12-14 11:00:00'), 3 => daySpan('2026-12-13 09:00:00')], '2026-12-14', '2026-12-14 11:00:00');

        expect($data->status)->toBe(DayStatus::Final)
            ->and($data->openEvents)->toBe([])
            ->and($data->finalAt?->toDateTimeString())->toBe('2026-12-14 11:00:00');
    });

    it('stays provisional while a round is still scheduled to run', function (): void {
        $data = dayPoints(dayStandings(dayEvents()), [1 => daySpan('2026-12-14 09:00:00'), 2 => daySpan('2026-12-14 11:00:00')], '2026-12-14', '2026-12-14 10:59:59');

        expect($data->status)->toBe(DayStatus::Provisional)
            ->and($data->openEvents)->toBe(['Chess'])
            ->and($data->finalAt)->toBeNull();
    });

    it('stays provisional while an event lacks an official final ranking, and returns to it when reopened', function (): void {
        $official = dayStandings([Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])]);
        $data = dayPoints($official, [1 => daySpan('2026-12-14 09:00:00'), 2 => daySpan('2026-12-14 10:00:00')], '2026-12-14');

        expect($data->status)->toBe(DayStatus::Provisional)
            ->and($data->openEvents)->toBe(['Chess']);
    });

    it('says a day with only additions has no scored events', function (): void {
        $official = dayStandings(dayEvents(), [new AdditionInput(1, Scene::BC, null, '2026-12-20', 10)]);
        $data = dayPoints($official, [1 => daySpan('2026-12-14 09:00:00')], '2026-12-20');

        expect($data->status)->toBe(DayStatus::NoEvents)
            ->and(dayRows($data)['BC'][0])->toBe(10);
    });

    it('returns an empty day when nothing is scheduled and no official standings exist', function (): void {
        $data = dayPoints(null, []);

        expect($data->day)->toBeNull()
            ->and($data->days)->toBe([])
            ->and($data->rows)->toBe([])
            ->and($data->status)->toBe(DayStatus::NoEvents);
    });
});

describe('views', function (): void {
    it('puts the projected day points beside the official ones', function (): void {
        $official = dayStandings([Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])]);
        $projected = dayStandings(dayEvents(), view: StandingView::Projected);
        $data = dayPoints($official, [1 => daySpan('2026-12-14 09:00:00'), 2 => daySpan('2026-12-14 10:00:00')], '2026-12-14', projected: $projected);
        $bc = array_find($data->rows, static fn (DayPointsRowData $row): bool => $row->teamCode === 'BC');

        expect($bc?->dayTenths)->toBe(100)
            ->and($bc?->projectedDayTenths)->toBe(180);
    });

    it('gives no day points for a percentage edition', function (): void {
        $base = Scene::input(dayEvents(), scoring: Scene::percentage([1 => ['Sports', 10000]]));
        $result = Scene::engine()->execute($base);
        $official = new StandingsData(1, StandingView::Official, CarbonImmutable::parse('2026-12-14 10:30:00', 'UTC'), 'hash', $result->rows, $result->events, $result->method);

        $data = dayPoints($official, [1 => daySpan('2026-12-14 09:00:00')]);

        expect($data->isPercentage)->toBeTrue()
            ->and($data->rows)->toBe([])
            ->and($data->days)->toBe([]);
    });
});
