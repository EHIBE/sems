<?php

declare(strict_types=1);

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Scoring\Actions\Engines\ComputePeriodTotals;
use App\Features\Scoring\DTOs\PeriodTotalsData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Support\DecidingMatch;

function sets(int $count = 3, int $final = 5, ?string $extra = null): MatchSettingsData
{
    return new MatchSettingsData(periodCount: $count, finalPeriodCount: $final, periodLabel: 'Set', extraPeriodLabel: $extra);
}

function quarters(?string $extra = null): MatchSettingsData
{
    return new MatchSettingsData(periodCount: 4, finalPeriodCount: 4, periodLabel: 'Quarter', extraPeriodLabel: $extra, periodWinnerRule: PeriodWinnerRule::HighestTotal);
}

/**
 * @param  list<int>  $first
 * @param  list<int>  $second
 */
function periods(MatchSettingsData $settings, array $first, array $second, bool $isDecidingMatch = false): PeriodTotalsData
{
    return new ComputePeriodTotals()->execute($settings, $isDecidingMatch, $first, $second);
}

/**
 * @return array{0: string|null, 1: int, 2: int, 3: int|null}
 */
function summary(PeriodTotalsData $totals): array
{
    return [$totals->problem, $totals->firstTotal, $totals->secondTotal, $totals->winnerSide];
}

it('counts the sets each side won and names the winner', function (): void {
    expect(summary(periods(sets(), [25, 25], [20, 18])))->toBe([null, 2, 0, 1])
        ->and(summary(periods(sets(), [25, 20, 13], [22, 25, 15])))->toBe([null, 1, 2, 2]);
});

it('uses the final count for the deciding match', function (): void {
    expect(periods(sets(), [25, 25], [20, 18], isDecidingMatch: true)->problem)->toBe('Enter every set played.')
        ->and(periods(sets(), [25, 25, 25], [20, 18, 10], isDecidingMatch: true)->winnerSide)->toBe(1);
});

it('refuses missing, extra, tied, uneven and out of range sets', function (): void {
    expect(periods(sets(), [], [])->problem)->toBe('Enter every set played.')
        ->and(periods(sets(), [25], [20])->problem)->toBe('Enter every set played.')
        ->and(periods(sets(), [25, 25, 25], [20, 20, 20])->problem)->toBe('The match was already decided before set 3.')
        ->and(periods(sets(), [25, 20], [25, 10])->problem)->toBe('Set 1 needs a winner.')
        ->and(periods(sets(), [25, 25], [20])->problem)->toBe('Both sides need a score for every set played.')
        ->and(periods(sets(), [1000, 25], [20, 20])->problem)->toBe('Each score must be from 0 to 999.')
        ->and(periods(sets(), [25, -1], [20, 20])->problem)->toBe('Each score must be from 0 to 999.');
});

it('treats an even split as a draw unless an extra period is set', function (): void {
    $games = sets(4, 4);
    $withDreamBreaker = sets(4, 4, 'DreamBreaker');

    expect(periods($games, [21, 21, 10, 10], [10, 10, 21, 21])->winnerSide)->toBeNull()
        ->and(periods($withDreamBreaker, [21, 21, 10, 10], [10, 10, 21, 21])->problem)->toBe('Enter every set played.')
        ->and(periods($withDreamBreaker, [21, 21, 10, 10, 15], [10, 10, 21, 21, 12])->winnerSide)->toBe(1)
        ->and(periods($withDreamBreaker, [21, 21, 10, 10, 15], [10, 10, 21, 21, 15])->problem)->toBe('DreamBreaker needs a winner.')
        ->and(periods($withDreamBreaker, [21, 21, 21, 10, 15], [10, 10, 10, 21, 12])->problem)->toBe('The match was already decided before set 4.');
});

it('sums the quarters and names the side with the higher total', function (): void {
    expect(summary(periods(quarters(), [20, 18, 25, 10], [22, 20, 15, 12])))->toBe([null, 73, 69, 1])
        ->and(periods(quarters(), [20, 20, 20, 20], [20, 20, 20, 20])->winnerSide)->toBeNull()
        ->and(periods(quarters(), [20, 20, 20], [20, 20, 20])->problem)->toBe('Enter every quarter played: 4.');
});

it('allows one overtime only when the quarters end level', function (): void {
    $overtime = quarters('Overtime');

    expect(periods($overtime, [20, 20, 20, 20, 9], [20, 20, 20, 20, 5])->winnerSide)->toBe(1)
        ->and(periods($overtime, [20, 20, 20, 20, 5], [20, 20, 20, 20, 5])->problem)->toBe('Overtime needs a winner.')
        ->and(periods($overtime, [21, 20, 20, 20, 5], [20, 20, 20, 20, 9])->problem)->toBe('Enter every quarter played: 4.')
        ->and(periods(quarters(), [20, 20, 20, 20, 9], [20, 20, 20, 20, 5])->problem)->toBe('Enter every quarter played: 4.');
});

function bracketRound(int $id, ?BracketSide $bracket, ?int $bracketRound = null): RoundData
{
    return new RoundData(id: $id, eventId: 1, name: 'Round', sequence: $id, kind: RoundKind::Informational, officialVersionId: null, entryOrder: [], format: RoundFormat::Match, bracket: $bracket, bracketRound: $bracketRound);
}

it('knows which match is the deciding one', function (): void {
    $single = [bracketRound(1, BracketSide::Winners, 1), bracketRound(2, BracketSide::Winners, 2), bracketRound(3, BracketSide::ThirdPlace, 2)];
    $double = [bracketRound(1, BracketSide::Winners, 1), bracketRound(2, BracketSide::GrandFinal, 1), bracketRound(3, BracketSide::GrandFinal, 2)];

    expect(array_map(static fn (RoundData $round): bool => DecidingMatch::is($round, $single), $single))->toBe([false, true, false])
        ->and(array_map(static fn (RoundData $round): bool => DecidingMatch::is($round, $double), $double))->toBe([false, true, true])
        ->and(DecidingMatch::is(bracketRound(4, BracketSide::Final, 4), []))->toBeTrue()
        ->and(DecidingMatch::is(bracketRound(5, null), []))->toBeFalse();
});
