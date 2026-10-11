<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\Tests\Support\Ranking;
use App\Features\Scoring\Tests\Support\RankingCase;

dataset('scoring golden worked examples', fn (): array => [
    'EX-A clean basketball final ranking' => [
        Ranking::caseOf(
            Ranking::ranks(1, 2, 3, 4, 5),
            Ranking::table(10, 8, 6, 4, 2),
            [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null]],
        ),
    ],
    'EX-B tie for second under average' => [
        Ranking::caseOf(
            Ranking::ranks(2, 1, 2, 4, 5),
            Ranking::table(10, 8, 6, 4, 2),
            [[2, 1, 100, 'gold'], [1, 2, 70, 'silver'], [3, 2, 70, 'silver'], [4, 4, 40, null], [5, 5, 20, null]],
        ),
    ],
    'EX-C fifth entry forfeits under close_gap' => [
        Ranking::caseOf(
            Ranking::ranks(1, 2, 3, 4, null),
            Ranking::table(10, 8, 6, 4, 2),
            [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, null, 0, null]],
        ),
    ],
    'EX-G three-way tie for second, placeholder awaiting OI-57' => [
        Ranking::caseOf(
            Ranking::ranks(1, 2, 2, 2, 5),
            Ranking::table(10, 7, 4, 2, 1),
            [[1, 1, 100, 'gold'], [2, 2, 43, 'silver'], [3, 2, 43, 'silver'], [4, 2, 43, 'silver'], [5, 5, 10, null]],
        ),
    ],
]);

dataset('scoring tie and forfeit policy combinations', function (): array {
    $entries = Ranking::ranks(1, 2, 2, null, 5);
    $table = Ranking::table(10, 8, 6, 4, 2);

    return [
        'average with close_gap' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 70, 'silver'], [3, 2, 70, 'silver'], [5, 4, 40, null], [4, null, 0, null]], TiePolicy::Average, ForfeitPolicy::CloseGap),
        ],
        'average with keep_rank' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 70, 'silver'], [3, 2, 70, 'silver'], [5, 5, 20, null], [4, null, 0, null]], TiePolicy::Average, ForfeitPolicy::KeepRank),
        ],
        'share_higher with close_gap' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 2, 80, 'silver'], [5, 4, 40, null], [4, null, 0, null]], TiePolicy::ShareHigher, ForfeitPolicy::CloseGap),
        ],
        'share_higher with keep_rank' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 2, 80, 'silver'], [5, 5, 20, null], [4, null, 0, null]], TiePolicy::ShareHigher, ForfeitPolicy::KeepRank),
        ],
        'share_lower with close_gap' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 60, 'silver'], [3, 2, 60, 'silver'], [5, 4, 40, null], [4, null, 0, null]], TiePolicy::ShareLower, ForfeitPolicy::CloseGap),
        ],
        'share_lower with keep_rank' => [
            Ranking::caseOf($entries, $table, [[1, 1, 100, 'gold'], [2, 2, 60, 'silver'], [3, 2, 60, 'silver'], [5, 5, 20, null], [4, null, 0, null]], TiePolicy::ShareLower, ForfeitPolicy::KeepRank),
        ],
    ];
});

dataset('scoring tie groups', function (): array {
    $table = Ranking::table(10, 8, 6, 4, 2);

    return [
        'tie of two at the top, average' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 3, 4, 5), $table, [[1, 1, 90, 'gold'], [2, 1, 90, 'gold'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null]], TiePolicy::Average),
        ],
        'tie of two at the top, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 3, 4, 5), $table, [[1, 1, 100, 'gold'], [2, 1, 100, 'gold'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null]], TiePolicy::ShareHigher),
        ],
        'tie of two at the top, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 3, 4, 5), $table, [[1, 1, 80, 'gold'], [2, 1, 80, 'gold'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null]], TiePolicy::ShareLower),
        ],
        'tie of three in the middle, average' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), $table, [[1, 1, 100, 'gold'], [2, 2, 60, 'silver'], [3, 2, 60, 'silver'], [4, 2, 60, 'silver'], [5, 5, 20, null]], TiePolicy::Average),
        ],
        'tie of three in the middle, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 2, 80, 'silver'], [4, 2, 80, 'silver'], [5, 5, 20, null]], TiePolicy::ShareHigher),
        ],
        'tie of three in the middle, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), $table, [[1, 1, 100, 'gold'], [2, 2, 40, 'silver'], [3, 2, 40, 'silver'], [4, 2, 40, 'silver'], [5, 5, 20, null]], TiePolicy::ShareLower),
        ],
        'tie of four at the top, average' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 5), $table, [[1, 1, 70, 'gold'], [2, 1, 70, 'gold'], [3, 1, 70, 'gold'], [4, 1, 70, 'gold'], [5, 5, 20, null]], TiePolicy::Average),
        ],
        'tie of four at the top, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 5), $table, [[1, 1, 100, 'gold'], [2, 1, 100, 'gold'], [3, 1, 100, 'gold'], [4, 1, 100, 'gold'], [5, 5, 20, null]], TiePolicy::ShareHigher),
        ],
        'tie of four at the top, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 5), $table, [[1, 1, 40, 'gold'], [2, 1, 40, 'gold'], [3, 1, 40, 'gold'], [4, 1, 40, 'gold'], [5, 5, 20, null]], TiePolicy::ShareLower),
        ],
        'tie of two at the bottom, average' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 4, 4), $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 4, 30, null], [5, 4, 30, null]], TiePolicy::Average),
        ],
        'tie of two at the bottom, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 4, 4), $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 4, 40, null]], TiePolicy::ShareHigher),
        ],
        'tie of two at the bottom, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 4, 4), $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 4, 20, null], [5, 4, 20, null]], TiePolicy::ShareLower),
        ],
        'every entry tied, average' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 1), $table, [[1, 1, 60, 'gold'], [2, 1, 60, 'gold'], [3, 1, 60, 'gold'], [4, 1, 60, 'gold'], [5, 1, 60, 'gold']], TiePolicy::Average),
        ],
        'every entry tied, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 1), $table, [[1, 1, 100, 'gold'], [2, 1, 100, 'gold'], [3, 1, 100, 'gold'], [4, 1, 100, 'gold'], [5, 1, 100, 'gold']], TiePolicy::ShareHigher),
        ],
        'every entry tied, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 1, 1, 1), $table, [[1, 1, 20, 'gold'], [2, 1, 20, 'gold'], [3, 1, 20, 'gold'], [4, 1, 20, 'gold'], [5, 1, 20, 'gold']], TiePolicy::ShareLower),
        ],
        'tie for third running past a three row table, average' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 3, 3), Ranking::table(10, 8, 6), [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 20, 'bronze'], [4, 3, 20, 'bronze'], [5, 3, 20, 'bronze']], TiePolicy::Average),
        ],
        'tie for third running past a three row table, share_higher' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 3, 3), Ranking::table(10, 8, 6), [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 60, 'bronze'], [4, 3, 60, 'bronze'], [5, 3, 60, 'bronze']], TiePolicy::ShareHigher),
        ],
        'tie for third running past a three row table, share_lower' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 3, 3), Ranking::table(10, 8, 6), [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 0, 'bronze'], [4, 3, 0, 'bronze'], [5, 3, 0, 'bronze']], TiePolicy::ShareLower),
        ],
    ];
});

dataset('scoring average rounding', fn (): array => [
    'exactly half a tenth rounds up' => [
        Ranking::caseOf(Ranking::ranks(1, 2, 2), Ranking::tenths(100, 75, 50), [[1, 1, 100, 'gold'], [2, 2, 63, 'silver'], [3, 2, 63, 'silver']]),
    ],
    'a third of a tenth below the half rounds down' => [
        Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), Ranking::tenths(100, 70, 40, 20, 10), [[1, 1, 100, 'gold'], [2, 2, 43, 'silver'], [3, 2, 43, 'silver'], [4, 2, 43, 'silver'], [5, 5, 10, null]]),
    ],
    'two thirds of a tenth rounds up' => [
        Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), Ranking::tenths(100, 70, 40, 30, 10), [[1, 1, 100, 'gold'], [2, 2, 47, 'silver'], [3, 2, 47, 'silver'], [4, 2, 47, 'silver'], [5, 5, 10, null]]),
    ],
    'a four way tie at exactly half a tenth rounds up' => [
        Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 2), Ranking::tenths(100, 70, 40, 30, 10), [[1, 1, 100, 'gold'], [2, 2, 38, 'silver'], [3, 2, 38, 'silver'], [4, 2, 38, 'silver'], [5, 2, 38, 'silver']]),
    ],
    'a mean that is a multiple of a tenth stays exact' => [
        Ranking::caseOf(Ranking::ranks(1, 2, 2), Ranking::tenths(100, 80, 60), [[1, 1, 100, 'gold'], [2, 2, 70, 'silver'], [3, 2, 70, 'silver']]),
    ],
]);

it('reproduces the worked examples of the scoring rules', function (RankingCase $case): void {
    $result = new ComputeEventPoints()->execute($case->input);

    expect(Ranking::rows($result))->toBe($case->rows);
})->with('scoring golden worked examples');

it('applies every tie policy together with every forfeit policy', function (RankingCase $case): void {
    $result = new ComputeEventPoints()->execute($case->input);

    expect(Ranking::rows($result))->toBe($case->rows);
})->with('scoring tie and forfeit policy combinations');

it('pays tied entries by the tie policy for ties of two, three and four at the top, the middle and the bottom', function (RankingCase $case): void {
    $result = new ComputeEventPoints()->execute($case->input);

    expect(Ranking::rows($result))->toBe($case->rows);
})->with('scoring tie groups');

it('rounds an average that is not a multiple of a tenth half up', function (RankingCase $case): void {
    $result = new ComputeEventPoints()->execute($case->input);

    expect(Ranking::rows($result))->toBe($case->rows);
})->with('scoring average rounding');

it('adds the points of EX-A, EX-B and EX-C into the EX-D standings', function (): void {
    $engine = new ComputeEventPoints;
    $table = Ranking::table(10, 8, 6, 4, 2);
    $events = [
        Ranking::ranks(1, 2, 3, 4, 5),
        Ranking::ranks(2, 1, 2, 4, 5),
        Ranking::ranks(1, 2, 3, 4, null),
    ];
    $totals = [];

    foreach ($events as $entries) {
        foreach (Ranking::tenthsByEntry($engine->execute(Ranking::input($entries, $table))) as $entryId => $tenths) {
            $totals[$entryId] = ($totals[$entryId] ?? 0) + $tenths;
        }
    }

    ksort($totals);

    expect($totals)->toBe([1 => 270, 2 => 260, 3 => 190, 4 => 120, 5 => 40]);
});

it('moves two points between the two entries when a correction swaps first and second as in EX-F', function (): void {
    $engine = new ComputeEventPoints;
    $table = Ranking::table(10, 8);

    $published = Ranking::tenthsByEntry($engine->execute(Ranking::input(Ranking::ranks(1, 2), $table)));
    $corrected = Ranking::tenthsByEntry($engine->execute(Ranking::input(Ranking::ranks(2, 1), $table)));

    expect($published)->toBe([1 => 100, 2 => 80])
        ->and($corrected)->toBe([2 => 100, 1 => 80])
        ->and($corrected[1] - $published[1])->toBe(-20)
        ->and($corrected[2] - $published[2])->toBe(20);
});

it('keeps the EX-G three-way tie within the documented rounding bound of its configured places', function (): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, 2, 2, 5), Ranking::table(10, 7, 4, 2, 1)));
    $tied = Ranking::tenthsByEntry($result);
    $awarded = $tied[2] + $tied[3] + $tied[4];

    expect($awarded)->toBe(129)
        ->and(abs(130 - $awarded) * 2)->toBeLessThanOrEqual(3);
});

it('pays the EX-G tie by the other tie policies as well', function (TiePolicy $policy, int $tenths): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, 2, 2, 5), Ranking::table(10, 7, 4, 2, 1), $policy));

    expect(Ranking::tenthsByEntry($result))->toBe([1 => 100, 2 => $tenths, 3 => $tenths, 4 => $tenths, 5 => 10]);
})->with([
    'share_higher' => [TiePolicy::ShareHigher, 70],
    'share_lower' => [TiePolicy::ShareLower, 20],
]);
