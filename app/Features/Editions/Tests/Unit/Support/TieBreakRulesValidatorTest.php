<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;
use App\Features\Editions\Support\TieBreakRulesValidator;
use App\Features\Editions\Tests\Support\FakeTieBreakParameterOptions;
use App\Features\Editions\Tests\Support\Inputs;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

function tieBreakValidator(): TieBreakRulesValidator
{
    return new TieBreakRulesValidator(new FakeTieBreakParameterOptions(
        [1 => [10 => 'Basketball', 11 => 'Volleyball'], 2 => [20 => 'Basketball']],
        [100 => 'Sports', 101 => 'Academics'],
    ));
}

it('accepts a complete valid list', function (): void {
    $attempt = function (): void {
        tieBreakValidator()->validate(1, [
            Inputs::rule(1, TieRuleType::TotalPoints),
            Inputs::rule(2, TieRuleType::GoldCount),
            Inputs::rule(3, TieRuleType::SilverCount),
            Inputs::rule(4, TieRuleType::BronzeCount),
            Inputs::rule(5, TieRuleType::EventRank, eventId: 10),
            Inputs::rule(6, TieRuleType::EventRank, eventId: 11),
            Inputs::rule(7, TieRuleType::CategoryPoints, categoryId: 100),
            Inputs::rule(8, TieRuleType::CategoryPoints, categoryId: 101),
            Inputs::rule(9, TieRuleType::FewerForfeits),
            Inputs::rule(10, TieRuleType::Manual),
        ]);
    };

    expect($attempt)->not->toThrow(InvalidTieBreakRulesException::class);
});

it('accepts a list that holds only total points', function (): void {
    $attempt = function (): void {
        tieBreakValidator()->validate(1, [Inputs::rule(1, TieRuleType::TotalPoints)]);
    };

    expect($attempt)->not->toThrow(InvalidTieBreakRulesException::class);
});

it('accepts exactly the largest list length', function (): void {
    $rules = [
        Inputs::rule(1, TieRuleType::TotalPoints),
        ...array_map(fn (int $position): TieBreakRuleData => Inputs::rule($position, TieRuleType::EventRank, eventId: 10_000 + $position), range(2, TieBreakRulesValidator::MAX_RULES)),
    ];
    $validator = new TieBreakRulesValidator(new FakeTieBreakParameterOptions([
        1 => array_combine(range(10_002, 10_000 + TieBreakRulesValidator::MAX_RULES), array_fill(0, TieBreakRulesValidator::MAX_RULES - 1, 'Event')),
    ]));

    $attempt = function () use ($validator, $rules): void {
        $validator->validate(1, $rules);
    };

    expect($attempt)->not->toThrow(InvalidTieBreakRulesException::class);
});

it('rejects a list that breaks a rule and names the problem', function (Closure $rules, string $detail): void {
    /** @var array<int, TieBreakRuleData> $list */
    $list = $rules();

    $attempt = function () use ($list): void {
        tieBreakValidator()->validate(1, $list);
    };

    $exception = Thrown::by($attempt, InvalidTieBreakRulesException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe($detail);
})->with([
    'an empty list' => [
        fn (): array => [],
        'The first tie-break rule must be total points.',
    ],
    'a first rule that is not total points' => [
        fn (): array => [Inputs::rule(1, TieRuleType::GoldCount), Inputs::rule(2, TieRuleType::TotalPoints)],
        'The first tie-break rule must be total points.',
    ],
    'total points repeated later' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::GoldCount), Inputs::rule(3, TieRuleType::TotalPoints)],
        'Total points can only be the first tie-break rule, not rule 3.',
    ],
    'a gap in the positions' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(3, TieRuleType::GoldCount)],
        'Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.',
    ],
    'a repeated position' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(1, TieRuleType::GoldCount)],
        'Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.',
    ],
    'positions that do not start at one' => [
        fn (): array => [Inputs::rule(0, TieRuleType::TotalPoints), Inputs::rule(1, TieRuleType::GoldCount)],
        'Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.',
    ],
    'positions out of order' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(3, TieRuleType::GoldCount), Inputs::rule(2, TieRuleType::SilverCount)],
        'Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.',
    ],
    'the same plain rule twice' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::GoldCount), Inputs::rule(3, TieRuleType::GoldCount)],
        'Rule 3 repeats an earlier gold_count rule.',
    ],
    'the same event rank twice' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank, eventId: 10), Inputs::rule(3, TieRuleType::EventRank, eventId: 10)],
        'Rule 3 repeats an earlier event_rank rule.',
    ],
    'the same category points twice' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::CategoryPoints, categoryId: 100), Inputs::rule(3, TieRuleType::CategoryPoints, categoryId: 100)],
        'Rule 3 repeats an earlier category_points rule.',
    ],
    'an event rank without an event' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank)],
        'Rule 2 (event_rank) takes an event and no category.',
    ],
    'an event rank with a category as well' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank, eventId: 10, categoryId: 100)],
        'Rule 2 (event_rank) takes an event and no category.',
    ],
    'category points without a category' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::CategoryPoints)],
        'Rule 2 (category_points) takes a category and no event.',
    ],
    'category points with an event as well' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::CategoryPoints, eventId: 10, categoryId: 100)],
        'Rule 2 (category_points) takes a category and no event.',
    ],
    'a plain rule with an event' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::GoldCount, eventId: 10)],
        'Rule 2 (gold_count) takes no event and no category.',
    ],
    'a plain rule with a category' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::FewerForfeits, categoryId: 100)],
        'Rule 2 (fewer_forfeits) takes no event and no category.',
    ],
    'total points with a category' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints, categoryId: 100)],
        'Rule 1 (total_points) takes no event and no category.',
    ],
    'a manual rule that is not last' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::Manual), Inputs::rule(3, TieRuleType::GoldCount)],
        'The manual decision rule must be last, not rule 2.',
    ],
    'a manual rule twice' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::Manual), Inputs::rule(3, TieRuleType::Manual)],
        'The manual decision rule must be last, not rule 2.',
    ],
    'an event that does not exist' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank, eventId: 999)],
        'Rule 2 names an event that is not part of this edition.',
    ],
    'an event of another edition' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank, eventId: 20)],
        'Rule 2 names an event that is not part of this edition.',
    ],
    'a category that does not exist' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::CategoryPoints, categoryId: 999)],
        'Rule 2 names a category that does not exist.',
    ],
    'more rules than the list may hold' => [
        fn (): array => [
            Inputs::rule(1, TieRuleType::TotalPoints),
            ...array_map(fn (int $position): TieBreakRuleData => Inputs::rule($position, TieRuleType::EventRank, eventId: $position), range(2, 101)),
        ],
        'A tie-break list may hold at most 100 rules.',
    ],
]);

it('reports the event and the position of a rule that names an unknown event', function (): void {
    $attempt = function (): void {
        tieBreakValidator()->validate(1, [
            Inputs::rule(1, TieRuleType::TotalPoints),
            Inputs::rule(2, TieRuleType::EventRank, eventId: 20),
        ]);
    };

    $exception = Thrown::by($attempt, InvalidTieBreakRulesException::class);

    expect($exception->problemExtensions())->toBe(['position' => 2, 'event_id' => 20]);
});

it('checks the structure before it asks the contract about events', function (): void {
    $options = new class implements TieBreakParameterOptions
    {
        public int $asked = 0;

        public function events(int $editionId): array
        {
            return [];
        }

        public function categories(): array
        {
            return [];
        }

        public function eventBelongsToEdition(int $eventId, int $editionId): bool
        {
            $this->asked++;

            return true;
        }

        public function categoryExists(int $categoryId): bool
        {
            $this->asked++;

            return true;
        }
    };

    $attempt = function () use ($options): void {
        new TieBreakRulesValidator($options)->validate(1, [
            Inputs::rule(1, TieRuleType::TotalPoints),
            Inputs::rule(2, TieRuleType::EventRank, eventId: 10),
            Inputs::rule(3, TieRuleType::GoldCount),
            Inputs::rule(4, TieRuleType::GoldCount),
        ]);
    };

    expect($attempt)->toThrow(InvalidTieBreakRulesException::class)
        ->and($options->asked)->toBe(0);
});
