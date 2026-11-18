<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingTeamInput;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Tests\Support\Scene;

/**
 * @param  array<int, StandingEventInput>  $events
 * @param  list<AdditionInput>  $additions
 * @param  list<DeductionInput>  $deductions
 * @param  array<int, TieBreakRuleData>|null  $rules
 * @param  array<int, StandingTeamInput>|null  $teams
 */
function withAdditions(array $events, array $additions, ?OverallScoringData $scoring = null, array $deductions = [], ?array $rules = null, ?array $teams = null): ComputeStandingsInput
{
    $base = Scene::input($events, rules: $rules, teams: $teams, scoring: $scoring);

    return new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, $base->tieDecisions, $base->scoring, $deductions, $additions);
}

/**
 * @return array<int, StandingEventInput>
 */
function additionEvents(): array
{
    return [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], categoryId: 2, categoryName: 'Academics'),
    ];
}

it('adds an addition to the team total only and keeps event points, places, medals and category points', function (): void {
    $without = Scene::engine()->execute(withAdditions(additionEvents(), []));
    $with = Scene::engine()->execute(withAdditions(additionEvents(), [new AdditionInput(1, Scene::CHS, 2, '2026-12-13', 75)]));
    $chs = Scene::row($with, 'CHS');

    expect(Scene::totals($with))->toMatchArray(['BC' => 180, 'CEAT' => 180, 'CEAS' => 120, 'SHS' => 80, 'CHS' => 115])
        ->and($chs->additionsTenths)->toBe(75)
        ->and($chs->additionsByDay)->toBe(['2026-12-13' => 75])
        ->and($chs->lines)->toEqual(Scene::row($without, 'CHS')->lines)
        ->and($chs->gold)->toBe(0)
        ->and($with->events)->toEqual($without->events)
        ->and(Scene::row($with, 'BC')->additionsTenths)->toBe(0);
});

it('stacks several awards of one team and sums them by awarded day', function (): void {
    $result = Scene::engine()->execute(withAdditions(additionEvents(), [
        new AdditionInput(1, Scene::SHS, 2, '2026-12-14', 75),
        new AdditionInput(2, Scene::SHS, 2, '2026-12-14', 75),
        new AdditionInput(3, Scene::SHS, null, '2026-12-12', 3000),
    ]));
    $shs = Scene::row($result, 'SHS');

    expect($shs->totalPointsTenths)->toBe(80 + 3150)
        ->and($shs->additionsTenths)->toBe(3150)
        ->and($shs->additionsByDay)->toBe(['2026-12-12' => 3000, '2026-12-14' => 150])
        ->and(Scene::order($result)[0])->toBe('SHS');
});

it('gives a team with no event points its additions as the total', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2])];

    $result = Scene::engine()->execute(withAdditions($events, [new AdditionInput(1, Scene::CHS, null, '2026-12-13', 300)]));

    expect(Scene::row($result, 'CHS')->totalPointsTenths)->toBe(300)
        ->and(Scene::row($result, 'CHS')->eventsCounted)->toBe(0);
});

it('lets an addition break a tie on the total and make a new one', function (): void {
    expect(Scene::tied(Scene::engine()->execute(withAdditions(additionEvents(), []))))->toBe(['BC', 'CEAT']);

    $result = Scene::engine()->execute(withAdditions(additionEvents(), [
        new AdditionInput(1, Scene::BC, null, '2026-12-13', 5),
        new AdditionInput(2, Scene::SHS, null, '2026-12-13', 40),
    ]));

    expect(Scene::ranks($result))->toMatchArray(['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 3])
        ->and(Scene::tied($result))->toBe(['CEAS', 'SHS']);
});

it('ignores additions in the category points tie-break', function (): void {
    $rules = Scene::rules(TieRuleType::TotalPoints, [TieRuleType::CategoryPoints, 2]);
    $events = [
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], table: Scene::points(10, 8)),
        Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2], table: Scene::points(10, 6), categoryId: 2, categoryName: 'Academics'),
    ];

    $result = Scene::engine()->execute(withAdditions($events, [new AdditionInput(1, Scene::BC, null, '2026-12-13', 20)], rules: $rules));

    expect(Scene::totals($result))->toMatchArray(['BC' => 180, 'CEAT' => 180])
        ->and(array_slice(Scene::order($result), 0, 2))->toBe(['CEAT', 'BC'])
        ->and(Scene::ranks($result))->toMatchArray(['CEAT' => 1, 'BC' => 2]);
});

it('shows additions beside the percentage overall score without changing it', function (): void {
    $scoring = Scene::percentage([1 => ['Sports', 6000], 2 => ['Academics', 4000]]);
    $without = Scene::engine()->execute(withAdditions(additionEvents(), [], $scoring));
    $with = Scene::engine()->execute(withAdditions(additionEvents(), [new AdditionInput(1, Scene::CHS, null, '2026-12-13', 3000)], $scoring));

    expect(Scene::scores($with))->toBe(Scene::scores($without))
        ->and(Scene::order($with))->toBe(Scene::order($without))
        ->and(Scene::row($with, 'CHS')->additionsTenths)->toBe(3000)
        ->and(Scene::row($with, 'CHS')->totalPointsTenths)->toBe(Scene::row($without, 'CHS')->totalPointsTenths + 3000);
});

it('applies deductions and additions apart', function (): void {
    $result = Scene::engine()->execute(withAdditions(additionEvents(), [new AdditionInput(1, Scene::BC, null, '2026-12-13', 50)], deductions: [new DeductionInput(1, 1, Scene::BC, 30)]));
    $bc = Scene::row($result, 'BC');

    expect($bc->totalPointsTenths)->toBe(180 - 30 + 50)
        ->and($bc->lines[0]->adjustedTenths())->toBe(70)
        ->and($bc->additionsTenths)->toBe(50);
});

it('gives the same standings and hash for the same additions in any order and a new hash when one changes', function (): void {
    $additions = [new AdditionInput(2, Scene::BC, null, '2026-12-14', 30), new AdditionInput(1, Scene::CEAT, 1, '2026-12-13', 75)];
    $hasher = new StandingsInputHasher;
    $input = withAdditions(additionEvents(), $additions);

    expect(Scene::engine()->execute($input))->toEqual(Scene::engine()->execute(withAdditions(additionEvents(), array_reverse($additions))))
        ->and($hasher->hash($input))->toBe($hasher->hash(withAdditions(additionEvents(), array_reverse($additions))))
        ->and($hasher->hash($input))->not->toBe($hasher->hash(withAdditions(additionEvents(), [$additions[0]])))
        ->and($hasher->hash(withAdditions(additionEvents(), [])))->toBe($hasher->hash(Scene::input(additionEvents())));
});

it('replays the COA 2026 summary: category totals after deductions plus total bonus give the grand total and category ranks ignore the bonus', function (): void {
    $categories = [1 => 'Academics', 2 => 'Socio-Cultural', 3 => 'Sports', 4 => 'Hiyas'];
    $afterDeductions = [
        Scene::BC => [1 => 5170, 2 => 6185, 3 => 22500, 4 => 4150],
        Scene::CEAT => [1 => 6175, 2 => 6540, 3 => 21650, 4 => 4525],
        Scene::CEAS => [1 => 4745, 2 => 6700, 3 => 20300, 4 => 4325],
        Scene::SHS => [1 => 5170, 2 => 6265, 3 => 19250, 4 => 5000],
    ];
    $bonus = [Scene::BC => 2800, Scene::CEAT => 2950, Scene::CEAS => 3075, Scene::SHS => 2850];
    $teams = array_intersect_key(Scene::teams(), $bonus);
    $events = [];
    $additions = [];

    foreach ($afterDeductions as $teamId => $byCategory) {
        foreach ($byCategory as $categoryId => $points) {
            $eventId = $categoryId * 10 + $teamId;
            $events[] = Scene::event($eventId, [$teamId => 1], table: Scene::points($points), categoryId: $categoryId, categoryName: $categories[$categoryId]);
        }

        $additions[] = new AdditionInput($teamId, $teamId, null, '2026-12-16', $bonus[$teamId] * 10);
    }

    $result = Scene::engine()->execute(withAdditions($events, $additions, teams: $teams));
    $tenths = [];
    $categoryRanks = [];

    foreach ($result->rows as $row) {
        foreach ($row->lines as $line) {
            $tenths[$line->categoryId][$row->teamCode] = ($tenths[$line->categoryId][$row->teamCode] ?? 0) + $line->adjustedTenths();
        }
    }

    foreach ($tenths as $categoryId => $byTeam) {
        foreach ($byTeam as $code => $value) {
            $categoryRanks[$categoryId][$code] = 1 + count(array_filter($byTeam, static fn (int $other): bool => $other > $value));
        }
    }

    expect(Scene::totals($result))->toMatchArray(['BC' => 408050, 'CEAT' => 418400, 'CEAS' => 391450, 'SHS' => 385350])
        ->and(Scene::order($result))->toBe(['CEAT', 'BC', 'CEAS', 'SHS'])
        ->and($categoryRanks[1])->toMatchArray(['BC' => 2, 'CEAT' => 1, 'CEAS' => 4, 'SHS' => 2])
        ->and($categoryRanks[2])->toMatchArray(['BC' => 4, 'CEAT' => 2, 'CEAS' => 1, 'SHS' => 3])
        ->and($categoryRanks[3])->toMatchArray(['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4])
        ->and($categoryRanks[4])->toMatchArray(['BC' => 4, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 1]);
});
