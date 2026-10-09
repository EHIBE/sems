<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\Tests\Support\InvalidInputCase;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsCase;
use App\Features\Standings\Tests\Support\WorkedExamples;
use Carbon\CarbonImmutable;

dataset('standings tie-break rule types', function (): array {
    $flat = Scene::points(5, 5, 5, 5, 5);
    $single = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], $flat)];

    return [
        'gold_count puts the department with the gold first' => [
            new StandingsCase($single, [
                'BC' => Scene::expect(1, 50, gold: 1, events: 1),
                'CEAS' => Scene::expect(2, 50, bronze: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(2, 50, silver: 1, events: 1, tied: true),
                'CHS' => Scene::expect(2, 50, events: 1, tied: true),
                'SHS' => Scene::expect(2, 50, events: 1, tied: true),
            ], Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount)),
        ],
        'silver_count puts the department with the silver first' => [
            new StandingsCase($single, [
                'CEAT' => Scene::expect(1, 50, silver: 1, events: 1),
                'BC' => Scene::expect(2, 50, gold: 1, events: 1, tied: true),
                'CEAS' => Scene::expect(2, 50, bronze: 1, events: 1, tied: true),
                'CHS' => Scene::expect(2, 50, events: 1, tied: true),
                'SHS' => Scene::expect(2, 50, events: 1, tied: true),
            ], Scene::rules(TieRuleType::TotalPoints, TieRuleType::SilverCount)),
        ],
        'bronze_count puts the department with the bronze first' => [
            new StandingsCase($single, [
                'CEAS' => Scene::expect(1, 50, bronze: 1, events: 1),
                'BC' => Scene::expect(2, 50, gold: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(2, 50, silver: 1, events: 1, tied: true),
                'CHS' => Scene::expect(2, 50, events: 1, tied: true),
                'SHS' => Scene::expect(2, 50, events: 1, tied: true),
            ], Scene::rules(TieRuleType::TotalPoints, TieRuleType::BronzeCount)),
        ],
        'event_rank separates every department that ranked differently in the named event' => [
            new StandingsCase($single, [
                'BC' => Scene::expect(1, 50, gold: 1, events: 1),
                'CEAT' => Scene::expect(2, 50, silver: 1, events: 1),
                'CEAS' => Scene::expect(3, 50, bronze: 1, events: 1),
                'SHS' => Scene::expect(4, 50, events: 1),
                'CHS' => Scene::expect(5, 50, events: 1),
            ], Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, 1])),
        ],
        'event_rank ranks a department without an entry in the named event last' => [
            new StandingsCase(
                [
                    Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], Scene::points(5, 5)),
                    Scene::event(2, [Scene::CEAS => 1, Scene::SHS => 2, Scene::CHS => 3], Scene::points(5, 5, 5)),
                ],
                [
                    'BC' => Scene::expect(1, 50, gold: 1, events: 1),
                    'CEAT' => Scene::expect(2, 50, silver: 1, events: 1),
                    'CEAS' => Scene::expect(3, 50, gold: 1, events: 1, tied: true),
                    'CHS' => Scene::expect(3, 50, bronze: 1, events: 1, tied: true),
                    'SHS' => Scene::expect(3, 50, silver: 1, events: 1, tied: true),
                ],
                Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, 1]),
            ),
        ],
        'event_rank on an event that has no counted result separates nobody' => [
            new StandingsCase($single, [
                'BC' => Scene::expect(1, 50, gold: 1, events: 1, tied: true),
                'CEAS' => Scene::expect(1, 50, bronze: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(1, 50, silver: 1, events: 1, tied: true),
                'CHS' => Scene::expect(1, 50, events: 1, tied: true),
                'SHS' => Scene::expect(1, 50, events: 1, tied: true),
            ], Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, 99])),
        ],
        'category_points puts the department with more points in the category first' => [
            new StandingsCase(
                [
                    Scene::event(1, [Scene::BC => 1], Scene::points(20), categoryId: 1),
                    Scene::event(2, [Scene::CEAT => 1], Scene::points(10), categoryId: 2),
                    Scene::event(3, [Scene::CEAT => 1], Scene::points(10), categoryId: 2),
                ],
                [
                    'BC' => Scene::expect(1, 200, gold: 1, events: 1),
                    'CEAT' => Scene::expect(2, 200, gold: 2, events: 2),
                    'CEAS' => Scene::expect(3, 0, tied: true),
                    'CHS' => Scene::expect(3, 0, tied: true),
                    'SHS' => Scene::expect(3, 0, tied: true),
                ],
                Scene::rules(TieRuleType::TotalPoints, [TieRuleType::CategoryPoints, 1]),
            ),
        ],
        'category_points for the other category reverses that pair' => [
            new StandingsCase(
                [
                    Scene::event(1, [Scene::BC => 1], Scene::points(20), categoryId: 1),
                    Scene::event(2, [Scene::CEAT => 1], Scene::points(10), categoryId: 2),
                    Scene::event(3, [Scene::CEAT => 1], Scene::points(10), categoryId: 2),
                ],
                [
                    'CEAT' => Scene::expect(1, 200, gold: 2, events: 2),
                    'BC' => Scene::expect(2, 200, gold: 1, events: 1),
                    'CEAS' => Scene::expect(3, 0, tied: true),
                    'CHS' => Scene::expect(3, 0, tied: true),
                    'SHS' => Scene::expect(3, 0, tied: true),
                ],
                Scene::rules(TieRuleType::TotalPoints, [TieRuleType::CategoryPoints, 2]),
            ),
        ],
        'fewer_forfeits puts the department with fewer forfeits first' => [
            new StandingsCase(
                [
                    Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2], Scene::points(10, 10)),
                    Scene::event(2, [Scene::BC => EntryStatus::Forfeit, Scene::CEAT => 1], Scene::points(0)),
                ],
                [
                    'CEAT' => Scene::expect(1, 100, gold: 1, silver: 1, events: 2),
                    'BC' => Scene::expect(2, 100, gold: 1, events: 2, forfeits: 1),
                    'CEAS' => Scene::expect(3, 0, tied: true),
                    'CHS' => Scene::expect(3, 0, tied: true),
                    'SHS' => Scene::expect(3, 0, tied: true),
                ],
                Scene::rules(TieRuleType::TotalPoints, TieRuleType::FewerForfeits),
            ),
        ],
    ];
});

dataset('standings competition ranking', fn (): array => [
    'a tie for first skips rank 2 and 3' => [
        new StandingsCase(
            [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 1, Scene::SHS => 4, Scene::CHS => 5], Scene::points(10, 10, 10, 4, 2), tie: TiePolicy::ShareHigher)],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1, tied: true),
                'CEAS' => Scene::expect(1, 100, gold: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(1, 100, gold: 1, events: 1, tied: true),
                'SHS' => Scene::expect(4, 40, events: 1),
                'CHS' => Scene::expect(5, 20, events: 1),
            ],
        ),
    ],
    'a tie at the bottom shares the last rank' => [
        new StandingsCase(
            [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 4], Scene::points(10, 8, 6, 4, 4), tie: TiePolicy::ShareHigher)],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1),
                'CEAT' => Scene::expect(2, 80, silver: 1, events: 1),
                'CEAS' => Scene::expect(3, 60, bronze: 1, events: 1),
                'CHS' => Scene::expect(4, 40, events: 1, tied: true),
                'SHS' => Scene::expect(4, 40, events: 1, tied: true),
            ],
        ),
    ],
    'two separate ties each take their own rank' => [
        new StandingsCase(
            [
                Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 3, Scene::CHS => 5], Scene::points(10, 10, 6, 6, 2), tie: TiePolicy::ShareHigher),
            ],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(1, 100, gold: 1, events: 1, tied: true),
                'CEAS' => Scene::expect(3, 60, bronze: 1, events: 1, tied: true),
                'SHS' => Scene::expect(3, 60, bronze: 1, events: 1, tied: true),
                'CHS' => Scene::expect(5, 20, events: 1),
            ],
        ),
    ],
    'no events leaves every department tied at rank 1 with zeros' => [
        new StandingsCase([], [
            'BC' => Scene::expect(1, 0, tied: true),
            'CEAS' => Scene::expect(1, 0, tied: true),
            'CEAT' => Scene::expect(1, 0, tied: true),
            'CHS' => Scene::expect(1, 0, tied: true),
            'SHS' => Scene::expect(1, 0, tied: true),
        ]),
    ],
]);

it('applies each tie-break rule type as documented', function (StandingsCase $case): void {
    expect($case->actual())->toBe($case->expected);
})->with('standings tie-break rule types');

it('ranks tied departments with competition ranking and flags them', function (StandingsCase $case): void {
    expect($case->actual())->toBe($case->expected);
})->with('standings competition ranking');

it('applies the rules in the order of their position, not the order of the list', function (): void {
    $events = WorkedExamples::exampleE();
    $goldThenLastEvent = Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount, [TieRuleType::EventRank, WorkedExamples::LAST_EVENT]);
    $lastEventThenGold = Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, WorkedExamples::LAST_EVENT], TieRuleType::GoldCount);

    expect(Scene::order(Scene::compute($events, $goldThenLastEvent)))->toBe(['CEAS', 'BC', 'CEAT', 'SHS', 'CHS']);
    expect(Scene::order(Scene::compute($events, $lastEventThenGold)))->toBe(['CEAS', 'CEAT', 'BC', 'SHS', 'CHS']);
    expect(Scene::order(Scene::compute($events, array_reverse($goldThenLastEvent))))->toBe(['CEAS', 'BC', 'CEAT', 'SHS', 'CHS']);
});

it('always orders by total points first, even when the rule list leaves total_points out', function (): void {
    $result = Scene::compute(WorkedExamples::exampleD(), Scene::rules(TieRuleType::GoldCount));

    expect(Scene::order($result))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);
    expect(Scene::tied($result))->toBe([]);
});

it('does not separate departments that no rule separates by id or by row order', function (): void {
    $departments = [
        Scene::BC => Scene::department(Scene::BC, 'ZZZ', 'Last by code', 'Team Z'),
        Scene::CEAT => Scene::department(Scene::CEAT, 'AAA', 'First by code', 'Team A'),
    ];
    $events = [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1], Scene::points(10, 10), tie: TiePolicy::ShareHigher)];

    $result = Scene::engine()->execute(Scene::input($events, departments: $departments));

    expect(Scene::ranks($result))->toBe(['AAA' => 1, 'ZZZ' => 1]);
    expect(Scene::tied($result))->toBe(['AAA', 'ZZZ']);
});

it('counts every entry of a department in an event', function (): void {
    $event = new StandingEventInput(
        eventId: 1,
        eventName: 'Basketball',
        categoryId: 1,
        categoryName: 'Sports',
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        tenthsByRank: Scene::points(10, 8, 6),
        departmentByEntry: [101 => Scene::BC, 102 => Scene::BC, 103 => Scene::CEAT],
        versionId: 10,
        versionNumber: 1,
        corrected: false,
        releasedAt: null,
        entries: [
            new EntryResultData(101, EntryStatus::Competing, 1),
            new EntryResultData(102, EntryStatus::Competing, 3),
            new EntryResultData(103, EntryStatus::Competing, 2),
        ],
    );

    $result = Scene::compute([$event]);
    $bc = Scene::row($result, 'BC');

    expect($bc->totalPointsTenths)->toBe(160);
    expect($bc->gold)->toBe(1);
    expect($bc->bronze)->toBe(1);
    expect($bc->eventsCounted)->toBe(1);
    expect(array_map(static fn (EventPointsLineData $line): array => [$line->displayedRank, $line->pointsTenths, $line->medal], $bc->lines))->toBe([
        [1, 100, Medal::Gold],
        [3, 60, Medal::Bronze],
    ]);
    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->departmentCode, $result->events[0]->ranks))->toBe(['1BC', '2CEAT', '3BC']);
});

it('counts forfeit, disqualification and no show as forfeits and pays nothing for them', function (): void {
    $result = Scene::compute([
        Scene::event(1, [Scene::BC => 1, Scene::CEAT => EntryStatus::Forfeit, Scene::CEAS => EntryStatus::Disqualified, Scene::SHS => EntryStatus::NoShow]),
        Scene::event(2, [Scene::CEAT => EntryStatus::Forfeit, Scene::BC => 1]),
    ]);

    expect(Scene::row($result, 'CEAT')->forfeitCount)->toBe(2);
    expect(Scene::row($result, 'CEAS')->forfeitCount)->toBe(1);
    expect(Scene::row($result, 'SHS')->forfeitCount)->toBe(1);
    expect(Scene::row($result, 'BC')->forfeitCount)->toBe(0);
    expect(Scene::totals($result))->toBe(['BC' => 200, 'CEAS' => 0, 'CEAT' => 0, 'CHS' => 0, 'SHS' => 0]);
});

it('lists an event in which nobody competed with no ranks', function (): void {
    $result = Scene::compute([Scene::event(1, [Scene::BC => EntryStatus::Forfeit, Scene::CEAT => EntryStatus::NoShow])]);

    expect($result->events[0]->ranks)->toBe([]);
    expect(Scene::row($result, 'BC')->eventsCounted)->toBe(1);
    expect(Scene::row($result, 'BC')->forfeitCount)->toBe(1);
});

it('uses the tie and forfeit policy of each event', function (): void {
    $placements = [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 2, Scene::SHS => EntryStatus::Forfeit, Scene::CHS => 5];
    $events = [
        Scene::event(1, $placements, tie: TiePolicy::ShareHigher, forfeit: ForfeitPolicy::KeepRank),
        Scene::event(2, $placements, tie: TiePolicy::ShareLower, forfeit: ForfeitPolicy::CloseGap),
    ];

    $totals = Scene::totals(Scene::compute($events));

    expect($totals['CEAT'])->toBe(80 + 60);
    expect($totals['CHS'])->toBe(20 + 40);
});

it('carries the previous ranks of a corrected event', function (): void {
    $event = Scene::event(
        1,
        [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
        releasedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'),
        versionNumber: 2,
        corrected: true,
        previous: [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
    );

    $counted = Scene::compute([$event])->events[0];

    expect($counted->corrected)->toBeTrue();
    expect($counted->versionNumber)->toBe(2);
    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->departmentCode, $counted->ranks))->toBe(['1CEAT', '2BC', '3CEAS', '4SHS', '5CHS']);
    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->departmentCode, $counted->previousRanks))->toBe(['1BC', '2CEAT', '3CEAS', '4SHS', '5CHS']);
    expect($counted->releasedAt?->equalTo(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBeTrue();
});

it('lists the counted rankings most recently released first, unreleased ones after them by version', function (): void {
    $events = [
        Scene::event(1, [Scene::BC => 1], releasedAt: CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'), versionId: 50),
        Scene::event(2, [Scene::BC => 1], releasedAt: CarbonImmutable::parse('2026-12-14 07:00:00', 'UTC'), versionId: 60),
        Scene::event(3, [Scene::BC => 1], versionId: 70),
        Scene::event(4, [Scene::BC => 1], versionId: 80),
        Scene::event(5, [Scene::BC => 1], releasedAt: CarbonImmutable::parse('2026-12-14 07:00:00', 'UTC'), versionId: 20),
    ];

    $order = array_map(static fn (StandingEventData $event): int => $event->eventId, Scene::compute($events)->events);

    expect($order)->toBe([2, 5, 1, 4, 3]);
});

it('reports no rows and no events when there is nothing to rank', function (): void {
    $result = Scene::engine()->execute(Scene::input([], departments: []));

    expect($result->rows)->toBe([]);
    expect($result->events)->toBe([]);
});

dataset('standings invalid inputs', fn (): array => [
    'a department listed twice' => [
        new InvalidInputCase(
            fn (): mixed => Scene::engine()->execute(Scene::input([], departments: [Scene::department(1, 'A', 'A', 'A'), Scene::department(1, 'B', 'B', 'B')])),
            'duplicate_department',
        ),
    ],
    'an event listed twice' => [
        new InvalidInputCase(
            fn (): mixed => Scene::compute([Scene::event(1, [Scene::BC => 1]), Scene::event(1, [Scene::CEAT => 1])]),
            'duplicate_event',
        ),
    ],
    'an entry that belongs to no department' => [
        new InvalidInputCase(
            fn (): mixed => Scene::compute([Scene::event(1, [Scene::BC => 1], departmentByEntry: [])]),
            'unknown_entry',
        ),
    ],
    'an entry of a department that is not in the input' => [
        new InvalidInputCase(
            fn (): mixed => Scene::engine()->execute(Scene::input([Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2])], departments: [Scene::BC => Scene::departments()[Scene::BC]])),
            'unknown_department',
        ),
    ],
    'an event_rank rule without an event' => [
        new InvalidInputCase(
            fn (): mixed => Scene::compute([Scene::event(1, [Scene::BC => 1])], [new TieBreakRuleData(1, TieRuleType::TotalPoints), new TieBreakRuleData(2, TieRuleType::EventRank)]),
            'rule_needs_event',
        ),
    ],
    'a category_points rule without a category' => [
        new InvalidInputCase(
            fn (): mixed => Scene::compute([Scene::event(1, [Scene::BC => 1])], [new TieBreakRuleData(1, TieRuleType::TotalPoints), new TieBreakRuleData(2, TieRuleType::CategoryPoints)]),
            'rule_needs_category',
        ),
    ],
    'a tie decision that does not order exactly its departments' => [
        new InvalidInputCase(
            fn (): mixed => Scene::compute([Scene::event(1, [Scene::BC => 1])], decisions: [Scene::decision(7, [Scene::BC, Scene::CEAT], [Scene::BC, Scene::CHS])]),
            'invalid_decision',
        ),
    ],
]);

it('refuses input it cannot rank instead of guessing', function (InvalidInputCase $case): void {
    expect($case->thrown()->problemExtensions()['rule'] ?? null)->toBe($case->rule);
})->with('standings invalid inputs');
