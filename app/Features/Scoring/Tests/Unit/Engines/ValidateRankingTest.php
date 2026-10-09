<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\Actions\Engines\ValidateRanking;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Tests\Support\Ranking;
use App\Features\Scoring\Tests\Support\SeededRandom;
use App\Features\Scoring\Tests\Support\ValidationCase;

dataset('scoring validator policies', [
    'close_gap' => ForfeitPolicy::CloseGap,
    'keep_rank' => ForfeitPolicy::KeepRank,
]);

dataset('scoring rankings valid under both policies', fn (): array => [
    'a clean ordering' => [ValidationCase::of(Ranking::ranks(1, 2, 3, 4, 5), ForfeitPolicy::CloseGap)],
    'a tie in the middle' => [ValidationCase::of(Ranking::ranks(1, 2, 2, 4), ForfeitPolicy::CloseGap)],
    'every entry tied' => [ValidationCase::of(Ranking::ranks(1, 1, 1), ForfeitPolicy::CloseGap)],
    'a tie at the bottom' => [ValidationCase::of(Ranking::ranks(1, 2, 3, 3), ForfeitPolicy::CloseGap)],
    'a tie at the top' => [ValidationCase::of(Ranking::ranks(1, 1, 3), ForfeitPolicy::CloseGap)],
    'a single entry' => [ValidationCase::of(Ranking::ranks(1), ForfeitPolicy::CloseGap)],
    'no entries' => [ValidationCase::of([], ForfeitPolicy::CloseGap)],
    'only entries out of the competition' => [ValidationCase::of(Ranking::ranks(null, null), ForfeitPolicy::CloseGap)],
    'a forfeit in last place' => [ValidationCase::of(Ranking::ranks(1, 2, 3, 4, null), ForfeitPolicy::CloseGap)],
]);

dataset('scoring rankings with a gap that a forfeit explains', fn (): array => [
    'a forfeit in the middle' => [ValidationCase::of(Ranking::ranks(1, 2, null, 4, 5), ForfeitPolicy::CloseGap, [[4, 'not_competition_ranking'], [5, 'not_competition_ranking']])],
    'a tie followed by a vacated rank' => [ValidationCase::of(Ranking::ranks(1, 2, 2, null, 5), ForfeitPolicy::CloseGap, [[5, 'not_competition_ranking']])],
    'a forfeit in first place' => [ValidationCase::of(Ranking::ranks(null, 2, 3), ForfeitPolicy::CloseGap, [[2, 'not_competition_ranking'], [3, 'not_competition_ranking']])],
]);

dataset('scoring invalid rankings', fn (): array => [
    'a tie that does not skip the next rank' => [ValidationCase::of(Ranking::ranks(1, 2, 2, 3), ForfeitPolicy::CloseGap, [[4, 'not_competition_ranking']])],
    'a skipped rank without a reason' => [ValidationCase::of(Ranking::ranks(1, 3), ForfeitPolicy::CloseGap, [[2, 'not_competition_ranking']])],
    'a gap larger than the forfeits explain' => [ValidationCase::of(Ranking::ranks(1, null, 4), ForfeitPolicy::CloseGap, [[3, 'not_competition_ranking']])],
    'ranks that do not start at one' => [ValidationCase::of(Ranking::ranks(2, 3), ForfeitPolicy::CloseGap, [[1, 'not_competition_ranking'], [2, 'not_competition_ranking']])],
    'a second group that reuses a place of the tie before it' => [ValidationCase::of(Ranking::ranks(1, 1, 1, 2), ForfeitPolicy::CloseGap, [[4, 'not_competition_ranking']])],
    'a competing entry without a rank' => [ValidationCase::of(
        [Ranking::competing(1, 1), new EntryResultData(2, EntryStatus::Competing, null), Ranking::competing(3, 2)],
        ForfeitPolicy::CloseGap,
        [[2, 'missing_rank']],
    )],
    'a rank below one' => [ValidationCase::of(
        [Ranking::competing(1, 0), Ranking::competing(2, 1)],
        ForfeitPolicy::CloseGap,
        [[1, 'invalid_rank']],
    )],
    'a negative rank' => [ValidationCase::of(
        [Ranking::competing(1, -2), Ranking::competing(2, 1)],
        ForfeitPolicy::CloseGap,
        [[1, 'invalid_rank']],
    )],
    'a rank on an entry that is out of the competition' => [ValidationCase::of(
        [Ranking::competing(1, 1), new EntryResultData(2, EntryStatus::Forfeit, 2), Ranking::competing(3, 2)],
        ForfeitPolicy::CloseGap,
        [[2, 'unexpected_rank']],
    )],
    'a rank on a disqualified entry' => [ValidationCase::of(
        [Ranking::competing(1, 1), new EntryResultData(2, EntryStatus::Disqualified, 1)],
        ForfeitPolicy::CloseGap,
        [[2, 'unexpected_rank']],
    )],
    'a rank on a no show entry' => [ValidationCase::of(
        [new EntryResultData(1, EntryStatus::NoShow, 1)],
        ForfeitPolicy::CloseGap,
        [[1, 'unexpected_rank']],
    )],
    'a duplicate entry id' => [ValidationCase::of(
        [Ranking::competing(1, 1), Ranking::competing(1, 2), Ranking::competing(2, 2)],
        ForfeitPolicy::CloseGap,
        [[1, 'duplicate_entry']],
    )],
    'an entry id that appears three times is reported once' => [ValidationCase::of(
        [Ranking::competing(1, 1), Ranking::competing(1, 1), Ranking::competing(1, 1)],
        ForfeitPolicy::CloseGap,
        [[1, 'duplicate_entry']],
    )],
    'several problems are listed in entry order' => [ValidationCase::of(
        [new EntryResultData(5, EntryStatus::Competing, null), Ranking::competing(3, 0), new EntryResultData(1, EntryStatus::Disqualified, 4), Ranking::competing(2, 1)],
        ForfeitPolicy::CloseGap,
        [[1, 'unexpected_rank'], [3, 'invalid_rank'], [5, 'missing_rank']],
    )],
]);

it('finds no violation in a ranking that is valid under either forfeit policy', function (ValidationCase $case, ForfeitPolicy $policy): void {
    $violations = new ValidateRanking()->execute(new ValidateRankingInput($case->input->entries, $policy));

    expect($violations)->toBe([]);
})->with('scoring rankings valid under both policies')->with('scoring validator policies');

it('accepts a gap that a status explains under keep_rank and refuses it under close_gap', function (ValidationCase $case): void {
    $entries = $case->input->entries;

    $underKeepRank = new ValidateRanking()->execute(new ValidateRankingInput($entries, ForfeitPolicy::KeepRank));
    $underCloseGap = new ValidateRanking()->execute(new ValidateRankingInput($entries, ForfeitPolicy::CloseGap));

    expect($underKeepRank)->toBe([])
        ->and(ValidationCase::flatten($underCloseGap))->toBe($case->violations);
})->with('scoring rankings with a gap that a forfeit explains');

it('reports the same violations under both forfeit policies for rankings that are wrong either way', function (ValidationCase $case, ForfeitPolicy $policy): void {
    $violations = new ValidateRanking()->execute(new ValidateRankingInput($case->input->entries, $policy));

    expect(ValidationCase::flatten($violations))->toBe($case->violations);
})->with('scoring invalid rankings')->with('scoring validator policies');

it('lists the violations in the same order whatever the order of the entries', function (ForfeitPolicy $policy): void {
    $entries = [
        new EntryResultData(5, EntryStatus::Competing, null),
        Ranking::competing(3, 0),
        new EntryResultData(1, EntryStatus::Disqualified, 4),
        Ranking::competing(2, 1),
        Ranking::competing(7, 4),
        Ranking::competing(8, 9),
        Ranking::competing(9, 9),
        Ranking::competing(9, 9),
    ];
    $validator = new ValidateRanking;
    $expected = $validator->execute(new ValidateRankingInput($entries, $policy));
    $random = new SeededRandom(7);

    foreach (range(1, 20) as $round) {
        $shuffled = $random->shuffled($entries);

        expect($validator->execute(new ValidateRankingInput($shuffled, $policy)))->toEqual($expected);
    }
})->with('scoring validator policies');

it('flags every entry of a group that breaks the ordering', function (): void {
    $violations = new ValidateRanking()->execute(new ValidateRankingInput(Ranking::ranks(1, 3, 3, 3), ForfeitPolicy::CloseGap));

    expect(ValidationCase::flatten($violations))->toBe([
        [2, 'not_competition_ranking'],
        [3, 'not_competition_ranking'],
        [4, 'not_competition_ranking'],
    ]);
});

it('accepts under keep_rank a group of ties that fits behind the forfeits', function (): void {
    $violations = new ValidateRanking()->execute(new ValidateRankingInput(Ranking::ranks(1, null, null, 4, 4), ForfeitPolicy::KeepRank));

    expect($violations)->toBe([]);
});

it('refuses under keep_rank a group of ties that needs more places than the entries have', function (): void {
    $violations = new ValidateRanking()->execute(new ValidateRankingInput(Ranking::ranks(1, null, 5, 5), ForfeitPolicy::KeepRank));

    expect(ValidationCase::flatten($violations))->toBe([[3, 'not_competition_ranking'], [4, 'not_competition_ranking']]);
});

it('does not change the entries it was given', function (): void {
    $entries = Ranking::ranks(1, 2, 2, null, 7);
    $before = $entries;

    new ValidateRanking()->execute(new ValidateRankingInput($entries, ForfeitPolicy::KeepRank));

    expect($entries)->toEqual($before);
});
