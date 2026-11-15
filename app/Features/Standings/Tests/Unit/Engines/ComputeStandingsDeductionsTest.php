<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Tests\Support\Scene;

/**
 * @param  array<int, StandingEventInput>  $events
 * @param  list<DeductionInput>  $deductions
 */
function withDeductions(array $events, array $deductions, ?OverallScoringData $scoring = null): ComputeStandingsInput
{
    $base = Scene::input($events, scoring: $scoring);

    return new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, $base->tieDecisions, $base->scoring, $deductions);
}

function computeWith(ComputeStandingsInput $input): ComputeStandingsResult
{
    return Scene::engine()->execute($input);
}

/**
 * @return array<int, StandingEventInput>
 */
function twoSportsEvents(): array
{
    return [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
    ];
}

it('subtracts a deduction from the team total and keeps its raw points, place and medal', function (): void {
    $result = computeWith(withDeductions(twoSportsEvents(), [new DeductionInput(1, 1, Scene::BC, 30)]));
    $bc = Scene::row($result, 'BC');
    $line = $bc->lines[0];

    expect(Scene::totals($result))->toMatchArray(['BC' => 150, 'CEAT' => 180])
        ->and(Scene::order($result))->toBe(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'])
        ->and($bc->gold)->toBe(1)
        ->and($line->pointsTenths)->toBe(100)
        ->and($line->deductedTenths)->toBe(30)
        ->and($line->adjustedTenths())->toBe(70)
        ->and($line->displayedRank)->toBe(1)
        ->and($result->events[1]->ranks[0]->teamCode)->toBe('BC');
});

it('sums several deductions of one team in one event and allows one equal to the points', function (): void {
    $result = computeWith(withDeductions(twoSportsEvents(), [
        new DeductionInput(1, 1, Scene::CHS, 5),
        new DeductionInput(2, 1, Scene::CHS, 15),
        new DeductionInput(3, 2, Scene::CHS, 20),
    ]));
    $chs = Scene::row($result, 'CHS');

    expect($chs->totalPointsTenths)->toBe(0)
        ->and($chs->lines[0]->deductedTenths)->toBe(20)
        ->and($chs->lines[1]->deductedTenths)->toBe(20);
});

it('lets a deduction break a tie and create a new one', function (): void {
    expect(Scene::tied(computeWith(withDeductions(twoSportsEvents(), []))))->toBe(['BC', 'CEAT']);

    $result = computeWith(withDeductions(twoSportsEvents(), [new DeductionInput(1, 2, Scene::CEAT, 20), new DeductionInput(2, 1, Scene::CEAS, 40)]));

    expect(Scene::ranks($result))->toMatchArray(['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 3])
        ->and(Scene::tied($result))->toBe(['CEAS', 'SHS']);
});

it('feeds adjusted category points into the percentage overall score', function (): void {
    $events = [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], categoryId: 1, categoryName: 'Sports'),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2], categoryId: 2, categoryName: 'Culture'),
    ];
    $scoring = Scene::percentage([1 => ['Sports', 5000], 2 => ['Culture', 5000]]);
    $base = Scene::input($events, teams: [Scene::BC => Scene::teams()[Scene::BC], Scene::CEAT => Scene::teams()[Scene::CEAT]], scoring: $scoring);

    $result = computeWith(new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, [], $base->scoring, [new DeductionInput(1, 1, Scene::BC, 40)]));
    $bc = Scene::row($result, 'BC');

    expect($bc->categoryScores[0]->pointsTenths)->toBe(60)
        ->and(Scene::scores($result))->toBe(['CEAT' => 10000, 'BC' => 7750])
        ->and(Scene::order($result))->toBe(['CEAT', 'BC']);
});

it('leaves out a deduction for an event the view does not count', function (): void {
    $result = computeWith(withDeductions([twoSportsEvents()[0]], [new DeductionInput(1, 2, Scene::BC, 30)]));

    expect(Scene::totals($result)['BC'])->toBe(100);
});

it('gives the same rows and hash for the same deductions in any order and a new hash when one changes', function (): void {
    $hasher = new StandingsInputHasher;
    $first = withDeductions(twoSportsEvents(), [new DeductionInput(1, 1, Scene::BC, 30), new DeductionInput(2, 2, Scene::CHS, 10)]);
    $shuffled = withDeductions(twoSportsEvents(), [new DeductionInput(2, 2, Scene::CHS, 10), new DeductionInput(1, 1, Scene::BC, 30)]);
    $changed = withDeductions(twoSportsEvents(), [new DeductionInput(1, 1, Scene::BC, 40), new DeductionInput(2, 2, Scene::CHS, 10)]);

    expect(computeWith($first))->toEqual(computeWith($shuffled))
        ->and($hasher->hash($first))->toBe($hasher->hash($shuffled))
        ->and($hasher->hash($changed))->not->toBe($hasher->hash($first))
        ->and($hasher->hash(withDeductions(twoSportsEvents(), [])))->toBe($hasher->hash(Scene::input(twoSportsEvents())))
        ->and($hasher->hash($first))->not->toBe($hasher->hash(Scene::input(twoSportsEvents())));
});

it('replays the COA 2026 academic summary: category points less deductions and the category rank', function (): void {
    $major = Scene::tenths(10000, 8750, 7500, 6250);
    $minor = Scene::tenths(5000, 4250, 3500, 2750);
    $placements = [
        [Scene::CEAT => 3, Scene::BC => 1, Scene::CEAS => 2],
        [Scene::CEAT => 4, Scene::BC => 2, Scene::CHS => 3, Scene::CEAS => 1],
        [Scene::CEAT => 3, Scene::BC => 2, Scene::CHS => 1, Scene::CEAS => 4],
        [Scene::CEAT => 2, Scene::BC => 1, Scene::CHS => 3],
        [Scene::CEAT => 4, Scene::BC => 2, Scene::CHS => 3, Scene::CEAS => 1],
        [Scene::CEAT => 2, Scene::BC => 4, Scene::CHS => 3, Scene::CEAS => 1],
    ];
    $events = [];

    foreach ($placements as $index => $placement) {
        $events[] = Scene::event($index + 1, $placement, $major, categoryName: 'Academics');
    }

    $events[] = Scene::event(7, [Scene::CEAT => 4, Scene::BC => 2, Scene::CHS => 1, Scene::CEAS => 3], $minor, categoryName: 'Academics');
    $events[] = Scene::event(8, [Scene::CEAT => 2, Scene::BC => 1, Scene::CHS => 4, Scene::CEAS => 3], $minor, categoryName: 'Academics');
    $teams = array_diff_key(Scene::teams(), [Scene::SHS => true]);
    $base = Scene::input($events, teams: $teams);
    $deductions = [new DeductionInput(1, 1, Scene::CEAT, 300), new DeductionInput(2, 4, Scene::CHS, 300), new DeductionInput(3, 2, Scene::CEAS, 300)];

    $before = computeWith($base);
    $after = computeWith(new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, [], $base->scoring, $deductions));

    expect(Scene::totals($before))->toMatchArray(['CEAT' => 52000, 'BC' => 61750, 'CHS' => 47750, 'CEAS' => 52000])
        ->and(Scene::totals($after))->toMatchArray(['CEAT' => 51700, 'BC' => 61750, 'CHS' => 47450, 'CEAS' => 51700])
        ->and(Scene::ranks($after))->toMatchArray(['BC' => 1, 'CEAT' => 2, 'CEAS' => 2, 'CHS' => 4]);
});
