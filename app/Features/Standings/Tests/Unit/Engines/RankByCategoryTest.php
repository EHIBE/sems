<?php

declare(strict_types=1);

use App\Features\Standings\Actions\Engines\RankByCategory;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\StandingTeamInput;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Tests\Support\Scene;
use Carbon\CarbonImmutable;

/**
 * @return array<int, StandingTeamInput>
 */
function categoryViewTeams(): array
{
    return array_intersect_key(Scene::teams(), [Scene::BC => true, Scene::CEAT => true, Scene::CEAS => true]);
}

function categoryViewStandings(bool $isPercentage = false): ComputeStandingsResult
{
    $events = [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3], categoryId: 1, categoryName: 'Sports'),
        Scene::event(2, [Scene::CEAT => 1, Scene::CEAS => 2, Scene::BC => 3], categoryId: 1, categoryName: 'Sports'),
        Scene::event(3, [Scene::CEAS => 1, Scene::BC => 2, Scene::CEAT => 3], categoryId: 2, categoryName: 'Academic'),
    ];
    $scoring = $isPercentage ? Scene::percentage([1 => ['Sports', 5000], 2 => ['Academic', 5000]]) : null;
    $base = Scene::input($events, teams: categoryViewTeams(), scoring: $scoring);

    return Scene::engine()->execute(new ComputeStandingsInput(
        $base->view,
        $base->teams,
        $base->events,
        $base->rules,
        [],
        $base->scoring,
        [new DeductionInput(1, null, Scene::CEAT, 20, 1, '2026-11-20'), new DeductionInput(2, 3, Scene::BC, 10)],
        [new AdditionInput(1, Scene::CEAS, null, '2026-11-20', 500)],
    ));
}

/**
 * @param  array<int, StandingRowData>  $rows
 */
function categoryViewData(array $rows): StandingsData
{
    return new StandingsData(1, StandingView::Released, CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'), str_repeat('a', 64), $rows, []);
}

/**
 * @param  list<StandingRowData>  $rows
 * @return array<string, array{rank: int, points: int, tied: bool}>
 */
function categoryViewSummary(array $rows): array
{
    $summary = [];

    foreach ($rows as $row) {
        $summary[$row->teamCode] = ['rank' => $row->rank, 'points' => $row->totalPointsTenths, 'tied' => $row->tied];
    }

    return $summary;
}

it('ranks by the category points less the category deductions, breaking a points tie on silver', function (): void {
    $sports = (new RankByCategory)->execute(categoryViewStandings()->rows, 1);

    expect(categoryViewSummary($sports))->toBe([
        'CEAT' => ['rank' => 1, 'points' => 160, 'tied' => false],
        'BC' => ['rank' => 2, 'points' => 160, 'tied' => false],
        'CEAS' => ['rank' => 3, 'points' => 140, 'tied' => false],
    ])
        ->and([$sports[0]->gold, $sports[0]->silver, $sports[0]->bronze])->toBe([1, 1, 0])
        ->and([$sports[1]->gold, $sports[1]->silver, $sports[1]->bronze])->toBe([1, 0, 1])
        ->and($sports[0]->categoryDeductions)->toBe([1 => 20])
        ->and($sports[0]->eventsCounted)->toBe(2);
});

it('counts the event deductions of the category and never the additions', function (): void {
    $academic = (new RankByCategory)->execute(categoryViewStandings()->rows, 2);

    expect(categoryViewSummary($academic))->toBe([
        'CEAS' => ['rank' => 1, 'points' => 100, 'tied' => false],
        'BC' => ['rank' => 2, 'points' => 70, 'tied' => false],
        'CEAT' => ['rank' => 3, 'points' => 60, 'tied' => false],
    ])
        ->and($academic[2]->categoryDeductions)->toBe([]);
});

it('gives the same raw category points in a percentage edition', function (): void {
    $accumulated = (new RankByCategory)->execute(categoryViewStandings()->rows, 1);
    $percentage = (new RankByCategory)->execute(categoryViewStandings(isPercentage: true)->rows, 1);

    expect(categoryViewSummary($percentage))->toBe(categoryViewSummary($accumulated))
        ->and(array_map(static fn (StandingRowData $row): ?int => $row->scoreHundredths, $percentage))->toBe([null, null, null]);
});

it('keeps teams equal on points and medals tied on a shared rank', function (): void {
    $result = Scene::compute([
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3]),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3]),
    ]);
    $view = (new RankByCategory)->execute(array_values(array_filter($result->rows, static fn (StandingRowData $row): bool => isset(categoryViewTeams()[$row->teamId]))), 1);

    expect(categoryViewSummary($view))->toBe([
        'BC' => ['rank' => 1, 'points' => 180, 'tied' => true],
        'CEAT' => ['rank' => 1, 'points' => 180, 'tied' => true],
        'CEAS' => ['rank' => 3, 'points' => 120, 'tied' => false],
    ]);
});

it('ranks every team on zero in a category with no counted event and lists only counted categories', function (): void {
    $rows = categoryViewStandings()->rows;
    $view = (new RankByCategory)->execute($rows, 9);

    expect(categoryViewSummary($view))->toBe([
        'BC' => ['rank' => 1, 'points' => 0, 'tied' => true],
        'CEAS' => ['rank' => 1, 'points' => 0, 'tied' => true],
        'CEAT' => ['rank' => 1, 'points' => 0, 'tied' => true],
    ])
        ->and(categoryViewData($rows)->countedCategoryIds())->toBe([1, 2])
        ->and(categoryViewData([])->countedCategoryIds())->toBe([])
        ->and((new RankByCategory)->execute([], 1))->toBe([]);
});

it('replays EX-M: the overall totals and both category views', function (): void {
    $rows = categoryViewStandings()->rows;
    $overall = [];

    foreach ($rows as $row) {
        $overall[$row->teamCode] = $row->totalPointsTenths;
    }

    expect($overall)->toEqualCanonicalizing(['CEAS' => 740, 'BC' => 230, 'CEAT' => 220])
        ->and(categoryViewSummary((new RankByCategory)->execute($rows, 1)))->toBe([
            'CEAT' => ['rank' => 1, 'points' => 160, 'tied' => false],
            'BC' => ['rank' => 2, 'points' => 160, 'tied' => false],
            'CEAS' => ['rank' => 3, 'points' => 140, 'tied' => false],
        ])
        ->and(categoryViewSummary((new RankByCategory)->execute($rows, 2)))->toBe([
            'CEAS' => ['rank' => 1, 'points' => 100, 'tied' => false],
            'BC' => ['rank' => 2, 'points' => 70, 'tied' => false],
            'CEAT' => ['rank' => 3, 'points' => 60, 'tied' => false],
        ]);
});
