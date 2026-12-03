<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Tests\Support\Scene;

/**
 * @return array<int, StandingEventInput>
 */
function sportsAndCulture(): array
{
    return [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], categoryId: 1, categoryName: 'Sports'),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2], categoryId: 2, categoryName: 'Culture'),
    ];
}

/**
 * @param  list<DeductionInput>  $deductions
 * @param  array<int, TieBreakRuleData>|null  $rules
 */
function cultureInput(array $deductions, ?array $rules = null, bool $isPercentage = false): ComputeStandingsInput
{
    $scoring = $isPercentage ? Scene::percentage([1 => ['Sports', 5000], 2 => ['Culture', 5000]]) : null;
    $base = Scene::input(sportsAndCulture(), $rules, teams: [Scene::BC => Scene::teams()[Scene::BC], Scene::CEAT => Scene::teams()[Scene::CEAT]], scoring: $scoring);

    return new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, [], $base->scoring, $deductions);
}

function categoryDeduction(int $id, int $teamId, int $categoryId, int $tenths, string $day = '2026-11-20'): DeductionInput
{
    return new DeductionInput($id, null, $teamId, $tenths, $categoryId, $day);
}

it('takes a category deduction from the team total and never from a line, place or medal', function (): void {
    $before = Scene::engine()->execute(cultureInput([]));
    $after = Scene::engine()->execute(cultureInput([categoryDeduction(1, Scene::BC, 2, 50)]));
    $bc = Scene::row($after, 'BC');

    expect(Scene::totals($after))->toMatchArray(['BC' => 130, 'CEAT' => 180])
        ->and($bc->lines)->toEqual(Scene::row($before, 'BC')->lines)
        ->and($bc->gold)->toBe(1)
        ->and($bc->categoryDeductionsByDay)->toBe(['2026-11-20' => 50])
        ->and($bc->categoryDeductions)->toBe([2 => 50])
        ->and($after->events)->toEqual($before->events);
});

it('takes no category deduction in a view that counts no event of that category', function (): void {
    $result = Scene::engine()->execute(cultureInput([categoryDeduction(1, Scene::BC, 3, 50)]));

    expect(Scene::totals($result))->toMatchArray(['BC' => 180, 'CEAT' => 180])
        ->and(Scene::row($result, 'BC')->categoryDeductionsByDay)->toBe([])
        ->and(Scene::row($result, 'BC')->categoryDeductions)->toBe([]);
});

it('counts a category deduction in the category points tie-break', function (): void {
    $rules = Scene::rules(TieRuleType::TotalPoints, [TieRuleType::CategoryPoints, 1]);
    $result = Scene::engine()->execute(cultureInput([categoryDeduction(1, Scene::BC, 1, 30), categoryDeduction(2, Scene::CEAT, 2, 30)], $rules));

    expect(Scene::totals($result))->toMatchArray(['BC' => 150, 'CEAT' => 150])
        ->and(Scene::order($result))->toBe(['CEAT', 'BC']);
});

it('feeds a category deduction into the percentage category score', function (): void {
    $result = Scene::engine()->execute(cultureInput([categoryDeduction(1, Scene::BC, 2, 40)], isPercentage: true));

    expect(Scene::row($result, 'BC')->categoryScores[1]->pointsTenths)->toBe(40)
        ->and(Scene::scores($result))->toBe(['CEAT' => 9000, 'BC' => 7000]);
});

it('hashes a category deduction apart from an event deduction of the same size', function (): void {
    $hasher = new StandingsInputHasher;
    $hash = $hasher->hash(cultureInput([categoryDeduction(1, Scene::BC, 2, 50)]));

    expect($hash)->not->toBe($hasher->hash(cultureInput([new DeductionInput(1, 2, Scene::BC, 50)])));
    expect($hash)->not->toBe($hasher->hash(cultureInput([categoryDeduction(1, Scene::BC, 2, 50, '2026-11-21')])));
});

it('replays EX-L: 50 points off the Socio-Cultural total and 500 WOW points for every team', function (): void {
    $events = [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], Scene::points(100, 80), categoryId: 3, categoryName: 'Socio-Cultural'),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2], Scene::points(100, 80), categoryId: 1, categoryName: 'Sports'),
    ];
    $base = Scene::input($events, teams: [Scene::BC => Scene::teams()[Scene::BC], Scene::CEAT => Scene::teams()[Scene::CEAT]]);
    $wow = [new AdditionInput(1, Scene::BC, null, '2026-11-20', 5000), new AdditionInput(2, Scene::CEAT, null, '2026-11-20', 5000)];

    $result = Scene::engine()->execute(new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, [], $base->scoring, [categoryDeduction(1, Scene::BC, 3, 500)], $wow));
    $bc = Scene::row($result, 'BC');

    expect(Scene::totals($result))->toMatchArray(['BC' => 6300, 'CEAT' => 6800])
        ->and(Scene::order($result))->toBe(['CEAT', 'BC'])
        ->and(array_map(static fn (EventPointsLineData $line): int => $line->adjustedTenths(), $bc->lines))->toBe([1000, 800])
        ->and($bc->gold)->toBe(1);
});
