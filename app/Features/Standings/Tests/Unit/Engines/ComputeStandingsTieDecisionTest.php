<?php

declare(strict_types=1);

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Standings\DTOs\TieDecisionInput;
use App\Features\Standings\Tests\Support\Scene;

it('leaves a tie alone when the rule list ends in manual and no decision is stored', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])];

    $result = Scene::compute($events, Scene::rules(TieRuleType::TotalPoints, TieRuleType::Manual));

    expect(Scene::ranks($result))->toBe(['BC' => 1, 'CEAT' => 1, 'CEAS' => 3, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe(['BC', 'CEAT']);
});

it('orders a tied group as the stored decision says and ends the tie', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])];
    $decisions = [Scene::decision(1, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC])];

    $result = Scene::compute($events, Scene::rules(TieRuleType::TotalPoints, TieRuleType::Manual), $decisions);

    expect(Scene::order($result))->toBe(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS']);
    expect(Scene::ranks($result))->toBe(['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe([]);
});

it('applies a stored decision even when the rule list has no manual rule, because a tie that remains is always for COA to decide', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])];
    $decisions = [Scene::decision(1, [Scene::CEAT, Scene::BC], [Scene::CEAT, Scene::BC])];

    $result = Scene::compute($events, Scene::rules(TieRuleType::TotalPoints), $decisions);

    expect(Scene::order($result))->toBe(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS']);
    expect(Scene::tied($result))->toBe([]);
});

it('gives a decided group the ranks it occupies and the next department the rank after them', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 1, Scene::SHS => 4, Scene::CHS => 5], Scene::points(10, 10, 10, 4, 2), tie: TiePolicy::ShareHigher)];
    $decisions = [Scene::decision(1, [Scene::BC, Scene::CEAT, Scene::CEAS], [Scene::CEAS, Scene::BC, Scene::CEAT])];

    $result = Scene::compute($events, decisions: $decisions);

    expect(Scene::ranks($result))->toBe(['CEAS' => 1, 'BC' => 2, 'CEAT' => 3, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe([]);
});

it('ignores a decision that does not cover exactly the departments still tied', function (TieDecisionInput $decision): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 1, Scene::SHS => 4, Scene::CHS => 5], Scene::points(10, 10, 10, 4, 2), tie: TiePolicy::ShareHigher)];

    $result = Scene::compute($events, decisions: [$decision]);

    expect(Scene::ranks($result))->toBe(['BC' => 1, 'CEAS' => 1, 'CEAT' => 1, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe(['BC', 'CEAS', 'CEAT']);
})->with(fn (): array => [
    'fewer departments than the tied group' => [Scene::decision(1, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC])],
    'more departments than the tied group' => [Scene::decision(1, [Scene::BC, Scene::CEAT, Scene::CEAS, Scene::SHS], [Scene::SHS, Scene::CEAS, Scene::CEAT, Scene::BC])],
    'a different group' => [Scene::decision(1, [Scene::SHS, Scene::CHS], [Scene::CHS, Scene::SHS])],
]);

it('lets the decision with the highest id win when two cover the same departments, whatever the order of the list', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])];
    $earlier = Scene::decision(3, [Scene::BC, Scene::CEAT], [Scene::BC, Scene::CEAT]);
    $later = Scene::decision(8, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]);

    $forwards = Scene::compute($events, decisions: [$earlier, $later]);
    $backwards = Scene::compute($events, decisions: [$later, $earlier]);

    expect(Scene::order($forwards))->toBe(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS']);
    expect($backwards)->toEqual($forwards);
});

it('decides only the departments the other rules leave tied', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], Scene::points(5, 5, 5, 5, 5))];
    $rules = Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount, TieRuleType::Manual);
    $stillTied = Scene::decision(2, [Scene::CEAT, Scene::CEAS, Scene::SHS, Scene::CHS], [Scene::CHS, Scene::SHS, Scene::CEAS, Scene::CEAT]);
    $everyone = Scene::decision(9, [Scene::BC, Scene::CEAT, Scene::CEAS, Scene::SHS, Scene::CHS], [Scene::CHS, Scene::SHS, Scene::CEAS, Scene::CEAT, Scene::BC]);

    $result = Scene::compute($events, $rules, [$stillTied, $everyone]);

    expect(Scene::order($result))->toBe(['BC', 'CHS', 'SHS', 'CEAS', 'CEAT']);
    expect(Scene::ranks($result))->toBe(['BC' => 1, 'CHS' => 2, 'SHS' => 3, 'CEAS' => 4, 'CEAT' => 5]);
    expect(Scene::tied($result))->toBe([]);
});

it('ignores a decision for departments that are not tied at all', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])];

    $result = Scene::compute($events, decisions: [Scene::decision(1, [Scene::BC, Scene::CHS], [Scene::CHS, Scene::BC])]);

    expect(Scene::order($result))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);
});

it('applies a decision at the position of the manual rule, before the rules listed after it', function (): void {
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], Scene::points(5, 5, 5, 5, 5))];
    $rules = Scene::rules(TieRuleType::TotalPoints, TieRuleType::Manual, TieRuleType::GoldCount);
    $decisions = [Scene::decision(1, [Scene::BC, Scene::CEAT, Scene::CEAS, Scene::SHS, Scene::CHS], [Scene::CHS, Scene::SHS, Scene::CEAS, Scene::CEAT, Scene::BC])];

    $result = Scene::compute($events, $rules, $decisions);

    expect(Scene::order($result))->toBe(['CHS', 'SHS', 'CEAS', 'CEAT', 'BC']);
});
