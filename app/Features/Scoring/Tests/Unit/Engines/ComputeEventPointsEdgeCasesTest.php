<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\DTOs\EntryPointsData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\EventPointsInput;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Exceptions\InvalidRankingException;
use App\Features\Scoring\Tests\Support\Ranking;
use App\Features\Scoring\Tests\Support\RankingCase;
use App\Features\Scoring\Tests\Support\SeededRandom;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

dataset('scoring every policy pair', fn (): array => Ranking::policyPairs());

dataset('scoring non competing statuses', [
    'forfeit' => EntryStatus::Forfeit,
    'disqualified' => EntryStatus::Disqualified,
    'no_show' => EntryStatus::NoShow,
]);

dataset('scoring medal cases', function (): array {
    $table = Ranking::table(10, 8, 6, 4, 2);

    return [
        'a tie for first gives both gold and skips silver' => [
            Ranking::caseOf(Ranking::ranks(1, 1, 3, 4, 5), $table, [[1, 1, 90, 'gold'], [2, 1, 90, 'gold'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null]]),
        ],
        'a tie for second gives all of them silver and skips bronze' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 2, 2, 5), $table, [[1, 1, 100, 'gold'], [2, 2, 60, 'silver'], [3, 2, 60, 'silver'], [4, 2, 60, 'silver'], [5, 5, 20, null]]),
        ],
        'a tie for third gives both bronze' => [
            Ranking::caseOf(Ranking::ranks(1, 2, 3, 3, 5), $table, [[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [3, 3, 50, 'bronze'], [4, 3, 50, 'bronze'], [5, 5, 20, null]]),
        ],
        'a forfeit before the podium moves the others up under close_gap' => [
            Ranking::caseOf(Ranking::ranks(1, null, 3, 4, 5), $table, [[1, 1, 100, 'gold'], [3, 2, 80, 'silver'], [4, 3, 60, 'bronze'], [5, 4, 40, null], [2, null, 0, null]]),
        ],
        'a forfeit before the podium leaves the others in place under keep_rank' => [
            Ranking::caseOf(Ranking::ranks(1, null, 3, 4, 5), $table, [[1, 1, 100, 'gold'], [3, 3, 60, 'bronze'], [4, 4, 40, null], [5, 5, 20, null], [2, null, 0, null]], TiePolicy::Average, ForfeitPolicy::KeepRank),
        ],
    ];
});

dataset('scoring invalid inputs', function (): array {
    $table = Ranking::table(10, 8, 6);

    return [
        'a duplicate entry id' => [
            Ranking::input([Ranking::competing(1, 1), Ranking::competing(1, 2), Ranking::competing(2, 2)], $table),
            'duplicate_entry',
        ],
        'a competing entry without a rank' => [
            Ranking::input([Ranking::competing(1, 1), new EntryResultData(2, EntryStatus::Competing, null)], $table),
            'missing_rank',
        ],
        'a rank of zero' => [
            Ranking::input([Ranking::competing(1, 0), Ranking::competing(2, 1)], $table),
            'invalid_rank',
        ],
        'a negative rank' => [
            Ranking::input([Ranking::competing(1, -3), Ranking::competing(2, 1)], $table),
            'invalid_rank',
        ],
        'a rank beyond the number of entries' => [
            Ranking::input([Ranking::competing(1, 1), Ranking::competing(2, 3)], $table),
            'rank_beyond_entries',
        ],
        'a rank so large that it could overflow the rows' => [
            Ranking::input([Ranking::competing(1, 1), Ranking::competing(2, PHP_INT_MAX)], $table),
            'rank_beyond_entries',
        ],
        'a negative value in the points table' => [
            Ranking::input([Ranking::competing(1, 1)], Ranking::tenths(100, -10)),
            'negative_points',
        ],
    ];
});

it('gives nobody points when the points table is empty but still ranks the entries', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, 2, null), [], $tie, $forfeit));

    expect(Ranking::rows($result))->toBe([
        [1, 1, 0, 'gold'],
        [2, 2, 0, 'silver'],
        [3, 2, 0, 'silver'],
        [4, null, 0, null],
    ]);
})->with('scoring every policy pair');

it('pays a lone entry the first row of the table', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1), Ranking::table(10, 8), $tie, $forfeit));

    expect(Ranking::rows($result))->toBe([[1, 1, 100, 'gold']]);
})->with('scoring every policy pair');

it('pays a lone entry nothing when the table is empty', function (): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1), []));

    expect(Ranking::rows($result))->toBe([[1, 1, 0, 'gold']]);
});

it('returns an empty result for an event without entries', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $result = new ComputeEventPoints()->execute(Ranking::input([], Ranking::table(10, 8), $tie, $forfeit));

    expect($result->entries)->toBe([]);
})->with('scoring every policy pair');

it('pays zero for ranks beyond the points table', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, 3, 4, 5, 6), Ranking::table(10, 8, 6), $tie, $forfeit));

    expect(Ranking::rows($result))->toBe([
        [1, 1, 100, 'gold'],
        [2, 2, 80, 'silver'],
        [3, 3, 60, 'bronze'],
        [4, 4, 0, null],
        [5, 5, 0, null],
        [6, 6, 0, null],
    ]);
})->with('scoring every policy pair');

it('lists every entry last, without rank or points, when all of them are out of the competition', function (EntryStatus $status, ForfeitPolicy $forfeit): void {
    $entries = [Ranking::out(3, $status), Ranking::out(1, $status), Ranking::out(2, $status)];

    $result = new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10, 8, 6), TiePolicy::Average, $forfeit));

    expect(Ranking::rows($result))->toBe([[1, null, 0, null], [2, null, 0, null], [3, null, 0, null]]);
})->with('scoring non competing statuses')->with([
    'close_gap' => ForfeitPolicy::CloseGap,
    'keep_rank' => ForfeitPolicy::KeepRank,
]);

it('treats forfeit, disqualified and no show alike under both forfeit policies', function (EntryStatus $status, ForfeitPolicy $forfeit): void {
    $entries = [Ranking::competing(1, 1), Ranking::competing(2, 2), Ranking::out(3, $status), Ranking::competing(4, 3)];

    $result = new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10, 8, 6, 4), TiePolicy::Average, $forfeit));

    expect(Ranking::rows($result))->toBe([[1, 1, 100, 'gold'], [2, 2, 80, 'silver'], [4, 3, 60, 'bronze'], [3, null, 0, null]])
        ->and($result->entries[3]->status)->toBe($status);
})->with('scoring non competing statuses')->with([
    'close_gap' => ForfeitPolicy::CloseGap,
    'keep_rank' => ForfeitPolicy::KeepRank,
]);

it('ignores a rank that was sent along with a non competing status', function (): void {
    $entries = [Ranking::competing(1, 1), new EntryResultData(2, EntryStatus::Disqualified, 2), Ranking::competing(3, 3)];

    $result = new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10, 8, 6), TiePolicy::Average, ForfeitPolicy::KeepRank));

    expect(Ranking::rows($result))->toBe([[1, 1, 100, 'gold'], [3, 3, 60, 'bronze'], [2, null, 0, null]]);
});

it('closes the gap a forfeit leaves and pays the freed row to the next entry under close_gap', function (): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, null, 4, 5), Ranking::table(10, 8, 6, 4, 2), TiePolicy::Average, ForfeitPolicy::CloseGap));

    expect(Ranking::rows($result))->toBe([
        [1, 1, 100, 'gold'],
        [2, 2, 80, 'silver'],
        [4, 3, 60, 'bronze'],
        [5, 4, 40, null],
        [3, null, 0, null],
    ]);
});

it('leaves a vacated rank unpaid under keep_rank so nobody receives its row', function (): void {
    $table = Ranking::table(10, 8, 6, 4, 2);

    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, null, 4, 5), $table, TiePolicy::Average, ForfeitPolicy::KeepRank));
    $awarded = Ranking::tenthsByEntry($result);

    expect(Ranking::rows($result))->toBe([
        [1, 1, 100, 'gold'],
        [2, 2, 80, 'silver'],
        [4, 4, 40, null],
        [5, 5, 20, null],
        [3, null, 0, null],
    ])
        ->and(array_sum($awarded))->toBe(240)
        ->and(array_sum($table) - array_sum($awarded))->toBe(60);
});

it('applies the close_gap renumbering to a tie that follows a vacated rank', function (): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 3, 3, null, 5), Ranking::table(10, 8, 6, 4, 2)));

    expect(Ranking::rows($result))->toBe([
        [1, 1, 100, 'gold'],
        [2, 2, 70, 'silver'],
        [3, 2, 70, 'silver'],
        [5, 4, 40, null],
        [4, null, 0, null],
    ]);
});

it('gives shared ranks the medal of the shared rank', function (RankingCase $case): void {
    $result = new ComputeEventPoints()->execute($case->input);

    expect(Ranking::rows($result))->toBe($case->rows);
})->with('scoring medal cases');

it('lists competing entries by rank then entry id and the others by entry id', function (): void {
    $entries = [
        Ranking::out(9),
        Ranking::competing(8, 2),
        Ranking::competing(4, 2),
        Ranking::out(2, EntryStatus::NoShow),
        Ranking::competing(7, 1),
        Ranking::competing(5, 4),
    ];

    $result = new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10, 8, 6, 4), TiePolicy::ShareHigher, ForfeitPolicy::KeepRank));

    expect(array_map(fn (EntryPointsData $entry): int => $entry->entryId, $result->entries))->toBe([7, 4, 8, 5, 2, 9]);
});

it('keeps the status of every entry in the result', function (): void {
    $entries = [Ranking::competing(1, 1), Ranking::out(2, EntryStatus::Disqualified), Ranking::out(3, EntryStatus::NoShow)];

    $result = new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10)));

    expect(array_map(fn (EntryPointsData $entry): EntryStatus => $entry->status, $result->entries))->toBe([EntryStatus::Competing, EntryStatus::Disqualified, EntryStatus::NoShow]);
});

it('returns the same result for the same input run twice', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $input = Ranking::input(Ranking::ranks(2, 1, 2, null, 5, 5), Ranking::table(10, 8, 6, 4, 2), $tie, $forfeit);
    $engine = new ComputeEventPoints;

    expect($engine->execute($input))->toEqual($engine->execute($input));
})->with('scoring every policy pair');

it('returns the same result whatever the order of the input entries', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $entries = Ranking::ranks(2, 1, 2, null, 5, 5, null, 8);
    $table = Ranking::table(10, 8, 6, 4, 2, 1);
    $engine = new ComputeEventPoints;
    $expected = $engine->execute(Ranking::input($entries, $table, $tie, $forfeit));
    $random = new SeededRandom(2026);

    foreach (range(1, 25) as $round) {
        $shuffled = $random->shuffled($entries);

        expect($engine->execute(Ranking::input($shuffled, $table, $tie, $forfeit)))->toEqual($expected);
    }
})->with('scoring every policy pair');

it('returns only whole numbers for ranks and points', function (TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $result = new ComputeEventPoints()->execute(Ranking::input(Ranking::ranks(1, 2, 2, 2, 5), Ranking::tenths(100, 70, 40, 20, 10), $tie, $forfeit));

    foreach ($result->entries as $entry) {
        expect($entry->pointsTenths)->toBeInt();
        expect($entry->displayedRank)->toBeInt();
    }
})->with('scoring every policy pair');

it('does not change the input it was given', function (): void {
    $entries = Ranking::ranks(2, 1, 2, null, 5);
    $table = Ranking::table(10, 8, 6, 4, 2);
    $before = [$entries, $table];

    new ComputeEventPoints()->execute(Ranking::input($entries, $table, TiePolicy::Average, ForfeitPolicy::CloseGap));

    expect([$entries, $table])->toEqual($before);
});

it('rejects invalid input with a validation problem that names the rule', function (EventPointsInput $input, string $rule): void {
    $exception = Thrown::by(fn (): mixed => new ComputeEventPoints()->execute($input), InvalidRankingException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions()['rule'])->toBe($rule);
})->with('scoring invalid inputs');

it('reports the lowest entry id first when several entries are invalid', function (): void {
    $entries = [new EntryResultData(9, EntryStatus::Competing, null), new EntryResultData(4, EntryStatus::Competing, 0)];

    $exception = Thrown::by(fn (): mixed => new ComputeEventPoints()->execute(Ranking::input($entries, Ranking::table(10))), InvalidRankingException::class);

    expect($exception->problemExtensions())->toBe(['rule' => 'invalid_rank', 'entry_id' => 4, 'rank' => 0]);
});

it('describes each invalid input in words an officer can act on', function (): void {
    expect(InvalidRankingException::duplicateEntry(3)->problemDetail())->toBe('Entry 3 appears more than once in the ranking.')
        ->and(InvalidRankingException::missingRank(3)->problemDetail())->toBe('Competing entry 3 has no rank.')
        ->and(InvalidRankingException::rankBelowOne(3, 0)->problemDetail())->toBe('Entry 3 has rank 0, but ranks start at 1.')
        ->and(InvalidRankingException::rankBeyondEntries(3, 9, 4)->problemDetail())->toBe('Entry 3 has rank 9, which is beyond the 4 entries of the event.')
        ->and(InvalidRankingException::negativePoints(2, -10)->problemDetail())->toBe('The points table gives rank 2 a negative value.');
});
