<?php

declare(strict_types=1);

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Tests\Support\Scene;
use Carbon\CarbonImmutable;

/**
 * @return array<string, array{ComputeStandingsInput}>
 */
function standingsInputVariants(): array
{
    $first = [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5];
    $second = [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5];
    $rules = Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount);
    $moment = CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC');
    $departments = Scene::departments();

    return [
        'another view' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], $rules, view: StandingView::Projected)],
        'another rank' => [Scene::input([Scene::event(1, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]), Scene::event(2, $second)], $rules)],
        'another status' => [Scene::input([Scene::event(1, array_replace($first, [Scene::CHS => EntryStatus::Forfeit])), Scene::event(2, $second)], $rules)],
        'another event name' => [Scene::input([Scene::event(1, $first, name: 'Renamed'), Scene::event(2, $second)], $rules)],
        'another category' => [Scene::input([Scene::event(1, $first, categoryId: 9), Scene::event(2, $second)], $rules)],
        'another category name' => [Scene::input([Scene::event(1, $first, categoryName: 'Culture'), Scene::event(2, $second)], $rules)],
        'another points table' => [Scene::input([Scene::event(1, $first, Scene::points(11, 8, 6, 4, 2)), Scene::event(2, $second)], $rules)],
        'another tie policy' => [Scene::input([Scene::event(1, $first, tie: TiePolicy::ShareLower), Scene::event(2, $second)], $rules)],
        'another forfeit policy' => [Scene::input([Scene::event(1, $first, forfeit: ForfeitPolicy::KeepRank), Scene::event(2, $second)], $rules)],
        'another version' => [Scene::input([Scene::event(1, $first, versionNumber: 2), Scene::event(2, $second)], $rules)],
        'another version id' => [Scene::input([Scene::event(1, $first, versionId: 99), Scene::event(2, $second)], $rules)],
        'a correction' => [Scene::input([Scene::event(1, $first, corrected: true), Scene::event(2, $second)], $rules)],
        'a release time' => [Scene::input([Scene::event(1, $first, releasedAt: $moment), Scene::event(2, $second)], $rules)],
        'a previous ranking' => [Scene::input([Scene::event(1, $first, previous: $second), Scene::event(2, $second)], $rules)],
        'one event fewer' => [Scene::input([Scene::event(1, $first)], $rules)],
        'another rule' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], Scene::rules(TieRuleType::TotalPoints, TieRuleType::SilverCount))],
        'a rule parameter' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, 1]))],
        'a tie decision' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], $rules, [Scene::decision(1, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC])])],
        'another department name' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], $rules, departments: array_replace($departments, [Scene::BC => Scene::department(Scene::BC, 'BC', 'Business and Commerce', 'Red Lions', '#C8102E')]))],
        'another department colour' => [Scene::input([Scene::event(1, $first), Scene::event(2, $second)], $rules, departments: array_replace($departments, [Scene::BC => Scene::department(Scene::BC, 'BC', 'Business College', 'Red Lions', '#000000')]))],
    ];
}

function standingsBaseInput(): ComputeStandingsInput
{
    return Scene::input(
        [
            Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]),
            Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5]),
        ],
        Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount),
    );
}

/**
 * @param  array<int, int>  $covered
 * @param  array<int, int>  $order
 */
function standingsInputWithDecision(array $covered, array $order): ComputeStandingsInput
{
    $base = standingsBaseInput();

    return Scene::input($base->events, $base->rules, [Scene::decision(1, $covered, $order)]);
}

it('hashes the same input to the same sha256 every time', function (): void {
    $hasher = new StandingsInputHasher;

    expect($hasher->hash(standingsBaseInput()))->toMatch('/^[0-9a-f]{64}$/');
    expect($hasher->hash(standingsBaseInput()))->toBe($hasher->hash(standingsBaseInput()));
});

it('hashes the same facts in any order to the same value', function (): void {
    $hasher = new StandingsInputHasher;
    $base = standingsBaseInput();
    $reordered = Scene::input(
        array_reverse($base->events),
        array_reverse($base->rules),
        departments: array_reverse($base->departments, true),
    );

    expect($hasher->hash($reordered))->toBe($hasher->hash($base));
});

it('hashes the departments of a tie decision as a set but its decided order as a sequence', function (): void {
    $hasher = new StandingsInputHasher;

    $inOrder = $hasher->hash(standingsInputWithDecision([Scene::BC, Scene::CEAT], [Scene::BC, Scene::CEAT]));
    $departmentsSwapped = $hasher->hash(standingsInputWithDecision([Scene::CEAT, Scene::BC], [Scene::BC, Scene::CEAT]));
    $orderSwapped = $hasher->hash(standingsInputWithDecision([Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));

    expect($departmentsSwapped)->toBe($inOrder);
    expect($orderSwapped)->not->toBe($inOrder);
});

it('hashes a different value when anything the standings depend on changes', function (ComputeStandingsInput $variant): void {
    $hasher = new StandingsInputHasher;

    expect($hasher->hash($variant))->not->toBe($hasher->hash(standingsBaseInput()));
})->with(fn (): array => standingsInputVariants());

it('versions the hash so a change of the engine can invalidate stored snapshots', function (): void {
    expect(StandingsInputHasher::VERSION)->toBeGreaterThanOrEqual(1);
});
