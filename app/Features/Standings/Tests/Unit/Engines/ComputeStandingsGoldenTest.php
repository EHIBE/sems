<?php

declare(strict_types=1);

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsCase;
use App\Features\Standings\Tests\Support\WorkedExamples;

dataset('standings golden worked examples', fn (): array => [
    'EX-A clean basketball final ranking' => [
        new StandingsCase(
            [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1),
                'CEAT' => Scene::expect(2, 80, silver: 1, events: 1),
                'CEAS' => Scene::expect(3, 60, bronze: 1, events: 1),
                'SHS' => Scene::expect(4, 40, events: 1),
                'CHS' => Scene::expect(5, 20, events: 1),
            ],
        ),
    ],
    'EX-B tie for second under average' => [
        new StandingsCase(
            [Scene::event(1, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5])],
            [
                'CEAT' => Scene::expect(1, 100, gold: 1, events: 1),
                'BC' => Scene::expect(2, 70, silver: 1, events: 1, tied: true),
                'CEAS' => Scene::expect(2, 70, silver: 1, events: 1, tied: true),
                'SHS' => Scene::expect(4, 40, events: 1),
                'CHS' => Scene::expect(5, 20, events: 1),
            ],
        ),
    ],
    'EX-C fifth entry forfeits under close_gap' => [
        new StandingsCase(
            [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => EntryStatus::Forfeit])],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1),
                'CEAT' => Scene::expect(2, 80, silver: 1, events: 1),
                'CEAS' => Scene::expect(3, 60, bronze: 1, events: 1),
                'SHS' => Scene::expect(4, 40, events: 1),
                'CHS' => Scene::expect(5, 0, events: 1, forfeits: 1),
            ],
        ),
    ],
    'EX-D overall standings after EX-A, EX-B and EX-C' => [
        new StandingsCase(WorkedExamples::exampleD(), WorkedExamples::exampleDSummary()),
    ],
    'EX-G three-way tie for second, placeholder awaiting OI-57' => [
        new StandingsCase(
            [Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 2, Scene::SHS => 2, Scene::CHS => 5], Scene::points(10, 7, 4, 2, 1))],
            [
                'BC' => Scene::expect(1, 100, gold: 1, events: 1),
                'CEAS' => Scene::expect(2, 43, silver: 1, events: 1, tied: true),
                'CEAT' => Scene::expect(2, 43, silver: 1, events: 1, tied: true),
                'SHS' => Scene::expect(2, 43, silver: 1, events: 1, tied: true),
                'CHS' => Scene::expect(5, 10, events: 1),
            ],
        ),
    ],
]);

dataset('standings golden tie-break example', function (): array {
    $decidedByGold = [
        'CEAS' => Scene::expect(1, 320, gold: 1, silver: 2, bronze: 1, events: 4),
        'BC' => Scene::expect(2, 270, gold: 2, silver: 1, events: 4, forfeits: 1),
        'CEAT' => Scene::expect(3, 270, gold: 1, silver: 2, events: 4),
        'SHS' => Scene::expect(4, 200, bronze: 2, events: 4),
        'CHS' => Scene::expect(5, 120, events: 4),
    ];

    return [
        'EX-E total points, then gold_count: two golds beat one gold' => [
            new StandingsCase(
                WorkedExamples::exampleE(),
                $decidedByGold,
                Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount, [TieRuleType::EventRank, WorkedExamples::BASKETBALL]),
            ),
        ],
        'EX-E equal bronze counts fall through to the Basketball rank' => [
            new StandingsCase(
                WorkedExamples::exampleE(),
                $decidedByGold,
                Scene::rules(TieRuleType::TotalPoints, TieRuleType::BronzeCount, [TieRuleType::EventRank, WorkedExamples::BASKETBALL]),
            ),
        ],
        'EX-E a forfeit in the named event ranks last' => [
            new StandingsCase(
                WorkedExamples::exampleE(),
                [
                    'CEAS' => Scene::expect(1, 320, gold: 1, silver: 2, bronze: 1, events: 4),
                    'CEAT' => Scene::expect(2, 270, gold: 1, silver: 2, events: 4),
                    'BC' => Scene::expect(3, 270, gold: 2, silver: 1, events: 4, forfeits: 1),
                    'SHS' => Scene::expect(4, 200, bronze: 2, events: 4),
                    'CHS' => Scene::expect(5, 120, events: 4),
                ],
                Scene::rules(TieRuleType::TotalPoints, [TieRuleType::EventRank, WorkedExamples::LAST_EVENT]),
            ),
        ],
        'EX-E total points alone leave BC and CEAT tied' => [
            new StandingsCase(
                WorkedExamples::exampleE(),
                [
                    'CEAS' => Scene::expect(1, 320, gold: 1, silver: 2, bronze: 1, events: 4),
                    'BC' => Scene::expect(2, 270, gold: 2, silver: 1, events: 4, forfeits: 1, tied: true),
                    'CEAT' => Scene::expect(2, 270, gold: 1, silver: 2, events: 4, tied: true),
                    'SHS' => Scene::expect(4, 200, bronze: 2, events: 4),
                    'CHS' => Scene::expect(5, 120, events: 4),
                ],
                Scene::rules(TieRuleType::TotalPoints),
            ),
        ],
    ];
});

it('computes the worked examples of the scoring rules', function (StandingsCase $case): void {
    expect($case->actual())->toBe($case->expected);
})->with('standings golden worked examples');

it('breaks the EX-E tie exactly as the rule list orders it', function (StandingsCase $case): void {
    expect($case->actual())->toBe($case->expected);
})->with('standings golden tie-break example');

it('lists the per-event breakdown of a department in event order', function (): void {
    $result = Scene::compute(WorkedExamples::exampleD());

    $lines = array_map(
        static fn (EventPointsLineData $line): array => [$line->eventId, $line->eventName, $line->status, $line->displayedRank, $line->pointsTenths, $line->medal],
        Scene::row($result, 'CHS')->lines,
    );

    expect($lines)->toBe([
        [1, 'EX-A', EntryStatus::Competing, 5, 20, null],
        [2, 'EX-B', EntryStatus::Competing, 5, 20, null],
        [3, 'EX-C', EntryStatus::Forfeit, null, 0, null],
    ]);

    $bc = array_map(
        static fn (EventPointsLineData $line): array => [$line->eventId, $line->displayedRank, $line->pointsTenths, $line->medal],
        Scene::row($result, 'BC')->lines,
    );

    expect($bc)->toBe([
        [1, 1, 100, Medal::Gold],
        [2, 2, 70, Medal::Silver],
        [3, 1, 100, Medal::Gold],
    ]);
});

it('lists the counted final rankings with their displayed ranks, newest version first', function (): void {
    $result = Scene::compute(WorkedExamples::exampleD());

    expect(array_map(static fn (StandingEventData $event): int => $event->eventId, $result->events))->toBe([3, 2, 1]);

    $second = $result->events[1];

    expect($second->eventName)->toBe('EX-B')
        ->and($second->categoryName)->toBe('Sports')
        ->and($second->versionNumber)->toBe(1)
        ->and($second->corrected)->toBeFalse()
        ->and($second->previousRanks)->toBe([])
        ->and(array_map(static fn (EventRankData $rank): array => [$rank->rank, $rank->departmentCode], $second->ranks))->toBe([
            [1, 'CEAT'],
            [2, 'BC'],
            [2, 'CEAS'],
            [4, 'SHS'],
            [5, 'CHS'],
        ]);

    $forfeited = $result->events[0];

    expect(array_map(static fn (EventRankData $rank): array => [$rank->rank, $rank->departmentCode], $forfeited->ranks))->toBe([
        [1, 'BC'],
        [2, 'CEAT'],
        [3, 'CEAS'],
        [4, 'SHS'],
    ]);
});
