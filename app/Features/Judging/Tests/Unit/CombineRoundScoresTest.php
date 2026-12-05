<?php

declare(strict_types=1);

use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\Actions\Engines\CombineRoundScores;
use App\Features\Judging\DTOs\RoundScoreInput;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;

/**
 * @param  list<RoundScoreInput>  $rounds
 * @return array<int, array{rank: int, total: int, tied: bool}>
 */
function combinedSummary(RoundRule $rule, array $rounds): array
{
    $summary = [];

    foreach ((new CombineRoundScores)->execute($rule, [1, 2, 3], $rounds) as $entry) {
        $summary[$entry->entryId] = ['rank' => $entry->rank, 'total' => $entry->totalThousandths, 'tied' => $entry->isTied];
    }

    ksort($summary);

    return $summary;
}

it('adds the judged round totals under sum_of_round_scores', function (): void {
    expect(combinedSummary(RoundRule::SumOfRoundScores, [
        new RoundScoreInput(10, null, [1 => 90000, 2 => 85000, 3 => 70000]),
        new RoundScoreInput(11, null, [1 => 60000, 2 => 95500, 3 => 79000]),
    ]))->toBe([
        1 => ['rank' => 2, 'total' => 150000, 'tied' => false],
        2 => ['rank' => 1, 'total' => 180500, 'tied' => false],
        3 => ['rank' => 3, 'total' => 149000, 'tied' => false],
    ]);
});

it('weights each round total under weighted_rounds', function (): void {
    expect(combinedSummary(RoundRule::WeightedRounds, [
        new RoundScoreInput(10, 30, [1 => 90000, 2 => 85000, 3 => 70000]),
        new RoundScoreInput(11, 70, [1 => 60000, 2 => 95500, 3 => 80000]),
    ]))->toBe([
        1 => ['rank' => 3, 'total' => 69000, 'tied' => false],
        2 => ['rank' => 1, 'total' => 92350, 'tied' => false],
        3 => ['rank' => 2, 'total' => 77000, 'tied' => false],
    ]);
});

it('shares a rank on an exact tie and rounds half up', function (): void {
    expect(combinedSummary(RoundRule::WeightedRounds, [
        new RoundScoreInput(10, 33, [1 => 1000, 2 => 1000, 3 => 0]),
        new RoundScoreInput(11, 67, [1 => 1001, 2 => 1001, 3 => 5]),
    ]))->toBe([
        1 => ['rank' => 1, 'total' => 1001, 'tied' => true],
        2 => ['rank' => 1, 'total' => 1001, 'tied' => true],
        3 => ['rank' => 3, 'total' => 3, 'tied' => false],
    ]);
});

it('refuses weights that do not total 100', function (): void {
    $rounds = [new RoundScoreInput(10, 30, [1 => 1]), new RoundScoreInput(11, 60, [1 => 1])];

    expect(fn (): array => (new CombineRoundScores)->execute(RoundRule::WeightedRounds, [1], $rounds))
        ->toThrow(InvalidTabulationInputException::class, 'total 90 percent');
});

it('does not need weights under sum_of_round_scores', function (): void {
    expect((new CombineRoundScores)->execute(RoundRule::SumOfRoundScores, [1], [new RoundScoreInput(10, null, [1 => 5])])[0]->totalThousandths)->toBe(5);
});
