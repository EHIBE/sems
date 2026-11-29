<?php

declare(strict_types=1);

use App\Features\Scoring\DTOs\MatchOutcomeData;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Support\SideResolver;

/**
 * @param  list<RoundSideData>  $sides
 */
function resolverRound(int $id, int $sequence, array $sides = []): RoundData
{
    return new RoundData($id, 7, 'Round '.$sequence, $sequence, RoundKind::Informational, null, [], RoundFormat::Match, sides: $sides);
}

it('keeps an entry side as its entry with no placeholder', function (): void {
    $round = resolverRound(1, 1, [new RoundSideData(1, 11), new RoundSideData(2, 12)]);

    expect((new SideResolver)->resolve($round, [], []))->toEqual([
        new ResolvedSideData(1, 11, null),
        new ResolvedSideData(2, 12, null),
    ]);
});

it('shows a sourced side as a placeholder until its source round is decided', function (): void {
    $round1 = resolverRound(1, 1);
    $round2 = resolverRound(2, 2);
    $final = resolverRound(3, 3, [new RoundSideData(1, null, 1, SideOutcome::Winner), new RoundSideData(2, null, 2, SideOutcome::Loser)]);

    $sides = (new SideResolver)->resolve($final, [1 => $round1, 2 => $round2], []);

    expect($sides)->toEqual([
        new ResolvedSideData(1, null, 'Winner of Round 1'),
        new ResolvedSideData(2, null, 'Loser of Round 2'),
    ])->and($sides[0]->isResolved())->toBeFalse();
});

it('resolves a sourced side to the winner or loser of its decided source round', function (): void {
    $final = resolverRound(3, 3, [new RoundSideData(1, null, 1, SideOutcome::Winner), new RoundSideData(2, null, 2, SideOutcome::Loser)]);

    $sides = (new SideResolver)->resolve(
        $final,
        [1 => resolverRound(1, 1), 2 => resolverRound(2, 2)],
        [1 => new MatchOutcomeData(11, 12), 2 => new MatchOutcomeData(13, 14)],
    );

    expect($sides)->toEqual([
        new ResolvedSideData(1, 11, 'Winner of Round 1'),
        new ResolvedSideData(2, 14, 'Loser of Round 2'),
    ])->and($sides[1]->isResolved())->toBeTrue();
});
