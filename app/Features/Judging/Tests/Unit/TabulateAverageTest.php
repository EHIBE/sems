<?php

declare(strict_types=1);

use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\DTOs\TabulationCriterion;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationSheet;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;
use App\Features\Judging\Tests\Support\SeededNumbers;
use App\Features\Judging\Tests\Support\Tabulations;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

dataset('judging invalid tabulation inputs', [
    'no entries' => ['no_entries'],
    'no criteria' => ['no_criteria'],
    'no judges' => ['no_judges'],
    'a duplicate entry' => ['duplicate_entry'],
    'a duplicate criterion' => ['duplicate_criterion'],
    'a duplicate judge' => ['duplicate_judge'],
    'weights that do not total 100' => ['weights_do_not_total'],
    'a weight of zero' => ['invalid_weight'],
    'a scale maximum of zero' => ['invalid_scale'],
    'a scale maximum beyond the column' => ['invalid_scale_large'],
    'a missing score' => ['missing_score'],
    'a missing entry' => ['missing_entry'],
    'a score for an unknown entry' => ['unknown_score'],
    'a score for an unknown criterion' => ['unknown_criterion'],
    'a negative score' => ['score_out_of_range'],
    'a score above the scale maximum' => ['score_above_maximum'],
    'more judges than the engine takes' => ['too_large'],
]);

function invalidTabulationInput(string $case): TabulationInput
{
    $weights = [1 => 3000, 2 => 4000, 3 => 3000];
    $row = [1 => 9000, 2 => 8500, 3 => 8500];
    $sheet = Tabulations::sheet(1, [10 => $row, 11 => $row]);

    return match ($case) {
        'no_entries' => Tabulations::input([], $weights, 10000, [$sheet]),
        'no_criteria' => Tabulations::input([10, 11], [], 10000, [$sheet]),
        'no_judges' => Tabulations::input([10, 11], $weights, 10000, []),
        'duplicate_entry' => Tabulations::input([10, 10], $weights, 10000, [$sheet]),
        'duplicate_criterion' => new TabulationInput([10, 11], [new TabulationCriterion(1, 5000, 10000), new TabulationCriterion(1, 5000, 10000)], [$sheet]),
        'duplicate_judge' => Tabulations::input([10, 11], $weights, 10000, [$sheet, Tabulations::sheet(1, [10 => $row, 11 => $row])]),
        'weights_do_not_total' => Tabulations::input([10, 11], [1 => 3000, 2 => 4000, 3 => 2000], 10000, [$sheet]),
        'invalid_weight' => Tabulations::input([10, 11], [1 => 0, 2 => 10000], 10000, [$sheet]),
        'invalid_scale' => Tabulations::input([10, 11], $weights, 0, [$sheet]),
        'invalid_scale_large' => Tabulations::input([10, 11], $weights, TabulateAverage::MAX_SCALE_THOUSANDTHS + 1, [$sheet]),
        'missing_score' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row, 11 => [1 => 9000, 2 => 8500]])]),
        'missing_entry' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row])]),
        'unknown_score' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row, 11 => $row, 12 => $row])]),
        'unknown_criterion' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row, 11 => [...$row, 4 => 1000]])]),
        'score_out_of_range' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row, 11 => [1 => -1, 2 => 8500, 3 => 8500]])]),
        'score_above_maximum' => Tabulations::input([10, 11], $weights, 10000, [Tabulations::sheet(1, [10 => $row, 11 => [1 => 10001, 2 => 8500, 3 => 8500]])]),
        'too_large' => Tabulations::input([10, 11], $weights, 10000, array_map(static fn (int $id): TabulationSheet => Tabulations::sheet($id, [10 => $row, 11 => $row]), range(1, TabulateAverage::MAX_JUDGES + 1))),
        default => throw new LogicException('Unknown case '.$case),
    };
}

function expectedTabulationRule(string $case): string
{
    return match ($case) {
        'invalid_scale_large' => 'invalid_scale',
        'missing_entry' => 'missing_score',
        'unknown_criterion' => 'unknown_score',
        'score_above_maximum' => 'score_out_of_range',
        default => $case,
    };
}

it('reproduces the wireframe example of the judging rules', function (): void {
    $input = Tabulations::input([31], [1 => 3000, 2 => 4000, 3 => 3000], 10000, [
        Tabulations::sheet(7, [31 => [1 => 9000, 2 => 8500, 3 => 8500]]),
    ]);

    $result = new TabulateAverage()->execute($input);

    expect($result->judgeCount)->toBe(1);
    expect($result->denominator)->toBe(1000000);
    expect($result->entries)->toHaveCount(1);
    expect($result->entries[0]->numerator)->toBe(86500000);
    expect($result->entries[0]->totalThousandths)->toBe(86500);
    expect($result->entries[0]->rank)->toBe(1);
    expect($result->entries[0]->isTied)->toBeFalse();
});

it('takes the mean across judges per criterion before it weighs', function (): void {
    $input = Tabulations::input([1, 2], [1 => 5000, 2 => 5000], 10000, [
        Tabulations::sheet(1, [1 => [1 => 8000, 2 => 6000], 2 => [1 => 9000, 2 => 5000]]),
        Tabulations::sheet(2, [1 => [1 => 9000, 2 => 6000], 2 => [1 => 9000, 2 => 4000]]),
        Tabulations::sheet(3, [1 => [1 => 7000, 2 => 9000], 2 => [1 => 9000, 2 => 6000]]),
    ]);

    $result = new TabulateAverage()->execute($input);

    expect(Tabulations::summary($result))->toBe([
        1 => ['rank' => 1, 'total' => 75000, 'tied' => false],
        2 => ['rank' => 2, 'total' => 70000, 'tied' => false],
    ]);
    expect($result->denominator)->toBe(3000000);
    expect($result->entries[0]->numerator)->toBe(225000000);
    expect($result->entries[1]->numerator)->toBe(210000000);
});

it('lists the entries best rank first', function (): void {
    $input = Tabulations::input([1, 2, 3], [1 => 10000], 10000, [
        Tabulations::sheet(1, [1 => [1 => 5000], 2 => [1 => 9000], 3 => [1 => 7000]]),
    ]);

    expect(Tabulations::order(new TabulateAverage()->execute($input)))->toBe([2, 3, 1]);
});

it('gives a perfect score a total of one hundred and a zero score a total of zero', function (): void {
    $input = Tabulations::input([1, 2], [1 => 6000, 2 => 4000], 5000, [
        Tabulations::sheet(1, [1 => [1 => 5000, 2 => 5000], 2 => [1 => 0, 2 => 0]]),
        Tabulations::sheet(2, [1 => [1 => 5000, 2 => 5000], 2 => [1 => 0, 2 => 0]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([
        1 => ['rank' => 1, 'total' => 100000, 'tied' => false],
        2 => ['rank' => 2, 'total' => 0, 'tied' => false],
    ]);
});

it('ranks tied entries with a shared rank and skips the ranks they occupy', function (): void {
    $input = Tabulations::input([1, 2, 3, 4], [1 => 10000], 10000, [
        Tabulations::sheet(1, [1 => [1 => 8000], 2 => [1 => 9000], 3 => [1 => 8000], 4 => [1 => 7000]]),
    ]);

    $result = new TabulateAverage()->execute($input);

    expect(Tabulations::summary($result))->toBe([
        2 => ['rank' => 1, 'total' => 90000, 'tied' => false],
        1 => ['rank' => 2, 'total' => 80000, 'tied' => true],
        3 => ['rank' => 2, 'total' => 80000, 'tied' => true],
        4 => ['rank' => 4, 'total' => 70000, 'tied' => false],
    ]);
    expect(Tabulations::order($result))->toBe([2, 1, 3, 4]);
});

it('ties every entry that has the same scores from every judge', function (): void {
    $input = Tabulations::input([5, 6, 7], [1 => 10000], 10000, [
        Tabulations::sheet(1, [5 => [1 => 6000], 6 => [1 => 6000], 7 => [1 => 6000]]),
        Tabulations::sheet(2, [5 => [1 => 7000], 6 => [1 => 7000], 7 => [1 => 7000]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([
        5 => ['rank' => 1, 'total' => 65000, 'tied' => true],
        6 => ['rank' => 1, 'total' => 65000, 'tied' => true],
        7 => ['rank' => 1, 'total' => 65000, 'tied' => true],
    ]);
});

it('rounds the displayed total half up to a thousandth', function (int $sumOfValues, int $expectedThousandths): void {
    $zero = [1 => [1 => 0]];
    $input = Tabulations::input([1], [1 => 10000], 10000, [
        Tabulations::sheet(1, [1 => [1 => $sumOfValues]]),
        Tabulations::sheet(2, $zero),
        Tabulations::sheet(3, $zero),
        Tabulations::sheet(4, $zero),
    ]);

    $entry = new TabulateAverage()->execute($input)->entries[0];

    expect($entry->totalThousandths)->toBe($expectedThousandths);
    expect($entry->numerator)->toBe(10000 * $sumOfValues);
})->with([
    'nothing' => [0, 0],
    'exactly two and a half thousandths rounds up' => [1, 3],
    'exactly five thousandths stays' => [2, 5],
    'exactly seven and a half thousandths rounds up' => [3, 8],
    'ten thousandths' => [4, 10],
]);

it('rounds a third of a thousandth down and two thirds up', function (int $sumOfValues, int $expectedThousandths): void {
    $zero = [1 => [1 => 0]];
    $input = Tabulations::input([1], [1 => 10000], 10000, [
        Tabulations::sheet(1, [1 => [1 => $sumOfValues]]),
        Tabulations::sheet(2, $zero),
        Tabulations::sheet(3, $zero),
    ]);

    expect(new TabulateAverage()->execute($input)->entries[0]->totalThousandths)->toBe($expectedThousandths);
})->with([
    'one third' => [1, 3],
    'two thirds' => [2, 7],
]);

it('compares entries on the exact numerators, never on the rounded totals', function (): void {
    $zero = [1 => [1 => 0], 2 => [1 => 0]];
    $sheets = [Tabulations::sheet(1, [1 => [1 => 1], 2 => [1 => 2]])];

    for ($judge = 2; $judge <= 20; $judge++) {
        $sheets[] = Tabulations::sheet($judge, $zero);
    }

    $summary = Tabulations::summary(new TabulateAverage()->execute(Tabulations::input([1, 2], [1 => 10000], 10000, $sheets)));

    expect($summary)->toBe([
        2 => ['rank' => 1, 'total' => 1, 'tied' => false],
        1 => ['rank' => 2, 'total' => 1, 'tied' => false],
    ]);
});

it('does not depend on the order of the entries, the criteria, the judges or the cells', function (): void {
    $weights = [1 => 2500, 2 => 5000, 3 => 2500];
    $sheets = [
        Tabulations::sheet(4, [1 => [1 => 9500, 2 => 8000, 3 => 7000], 2 => [1 => 6000, 2 => 9500, 3 => 9000], 3 => [1 => 8000, 2 => 8000, 3 => 8000]]),
        Tabulations::sheet(2, [1 => [1 => 7000, 2 => 7500, 3 => 9500], 2 => [1 => 8500, 2 => 9000, 3 => 6000], 3 => [1 => 8000, 2 => 8000, 3 => 8000]]),
        Tabulations::sheet(9, [1 => [1 => 8000, 2 => 8500, 3 => 8500], 2 => [1 => 9000, 2 => 7000, 3 => 7500], 3 => [1 => 8000, 2 => 8000, 3 => 8000]]),
    ];

    $engine = new TabulateAverage;
    $forward = $engine->execute(Tabulations::input([1, 2, 3], $weights, 10000, $sheets));
    $backward = $engine->execute(Tabulations::reversed([1, 2, 3], $weights, 10000, $sheets));

    expect($backward)->toEqual($forward);
    expect($engine->execute(Tabulations::input([1, 2, 3], $weights, 10000, $sheets)))->toEqual($forward);
});

it('returns the same result for any order of a random valid input and a valid competition ranking', function (int $seed): void {
    $random = new SeededNumbers($seed);
    $entryIds = range(1, $random->between(2, 8));
    $criterionCount = $random->between(1, 4);
    $weights = [];

    for ($criterion = 1; $criterion < $criterionCount; $criterion++) {
        $weights[$criterion] = $random->between(1, 20) * 100;
    }

    $weights[$criterionCount] = 10000 - array_sum($weights);
    $scaleMax = $random->between(1, 20) * 1000;
    $judgeCount = $random->between(1, 7);
    $sheets = [];

    for ($judge = 1; $judge <= $judgeCount; $judge++) {
        $values = [];

        foreach ($entryIds as $entryId) {
            foreach (array_keys($weights) as $criterionId) {
                $values[$entryId][$criterionId] = $random->between(0, intdiv($scaleMax, 500)) * 500;
            }
        }

        $sheets[] = Tabulations::sheet($judge, $values);
    }

    $engine = new TabulateAverage;
    $forward = $engine->execute(Tabulations::input($entryIds, $weights, $scaleMax, $sheets));
    $backward = $engine->execute(Tabulations::reversed($entryIds, $weights, $scaleMax, $sheets));

    expect($backward)->toEqual($forward);
    expect($forward->entries[0]->rank)->toBe(1);

    $previousNumerator = null;

    foreach ($forward->entries as $position => $entry) {
        expect($entry->rank)->toBeLessThanOrEqual($position + 1);
        expect($entry->totalThousandths)->toBeBetween(0, 100000);

        if ($previousNumerator !== null) {
            expect($entry->numerator)->toBeLessThanOrEqual($previousNumerator);
        }

        $previousNumerator = $entry->numerator;
    }
})->with([1, 2, 3, 5, 8, 13, 21, 34, 55, 89, 144, 233]);

it('refuses input that cannot be tabulated exactly with a typed error', function (string $case): void {
    $exception = Thrown::by(
        function () use ($case): void {
            new TabulateAverage()->execute(invalidTabulationInput($case));
        },
        InvalidTabulationInputException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect($exception->problemExtensions()['rule'] ?? null)->toBe(expectedTabulationRule($case));
})->with('judging invalid tabulation inputs');

it('names the entry, the criterion and the judge assignment of a missing score', function (): void {
    $input = Tabulations::input([10], [1 => 5000, 2 => 5000], 10000, [Tabulations::sheet(42, [10 => [1 => 5000]])]);

    $exception = Thrown::by(
        function () use ($input): void {
            new TabulateAverage()->execute($input);
        },
        InvalidTabulationInputException::class,
    );

    expect($exception->problemExtensions())->toBe(['rule' => 'missing_score', 'judge_assignment_id' => 42, 'entry_id' => 10, 'criterion_id' => 2]);
});

it('stores the exact numerators in the output array', function (): void {
    $input = Tabulations::input([31], [1 => 3000, 2 => 4000, 3 => 3000], 10000, [
        Tabulations::sheet(7, [31 => [1 => 9000, 2 => 8500, 3 => 8500]]),
    ]);

    expect(new TabulateAverage()->execute($input)->toArray())->toBe([
        'judge_count' => 1,
        'denominator' => 1000000,
        'entries' => [
            ['entry_id' => 31, 'numerator' => 86500000, 'total_thousandths' => 86500, 'rank' => 1, 'tied' => false],
        ],
    ]);
});

it('handles the largest judge count and scale the engine accepts without losing precision', function (): void {
    $max = TabulateAverage::MAX_SCALE_THOUSANDTHS;
    $sheets = [];

    for ($judge = 1; $judge <= TabulateAverage::MAX_JUDGES; $judge++) {
        $sheets[] = Tabulations::sheet($judge, [1 => [1 => $max], 2 => [1 => $max - 1]]);
    }

    $result = new TabulateAverage()->execute(Tabulations::input([1, 2], [1 => 10000], $max, $sheets));

    expect($result->entries[0]->totalThousandths)->toBe(100000);
    expect($result->entries[0]->numerator)->toBe(10000 * TabulateAverage::MAX_JUDGES * $max);
    expect($result->entries[1]->rank)->toBe(2);
    expect($result->entries[1]->totalThousandths)->toBe(100000);
});

it('is a pure function of its input', function (): void {
    $input = Tabulations::input([1, 2], [1 => 10000], 10000, [Tabulations::sheet(1, [1 => [1 => 7000], 2 => [1 => 7000]])]);

    $engine = new TabulateAverage;

    expect($engine->execute($input))->toEqual($engine->execute($input));
});
