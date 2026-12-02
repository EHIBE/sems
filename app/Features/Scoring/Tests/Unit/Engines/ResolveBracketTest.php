<?php

declare(strict_types=1);

use App\Features\Scoring\Actions\Engines\ComputeLeagueTable;
use App\Features\Scoring\Actions\Engines\DeriveBracketPlacings;
use App\Features\Scoring\Actions\Engines\PlanDoubleElimination;
use App\Features\Scoring\Actions\Engines\PlanRoundRobin;
use App\Features\Scoring\Actions\Engines\PlanRoundRobinFinal;
use App\Features\Scoring\Actions\Engines\PlanSingleElimination;
use App\Features\Scoring\Actions\Engines\ResolveBracket;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\LeagueRowData;
use App\Features\Scoring\DTOs\MatchResultData;
use App\Features\Scoring\DTOs\ResolveBracketInput;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;
use App\Features\Scoring\Enums\TeamStanding;
use App\Features\Scoring\Support\PlanRounds;
use App\Features\Scoring\Tests\Support\BracketPlayout;

function resolver(): ResolveBracket
{
    return new ResolveBracket(new DeriveBracketPlacings, new ComputeLeagueTable);
}

/**
 * @param  Closure(int, int): int  $winner
 * @return array<int, MatchResultData>
 */
function playedResults(BracketPlanData $plan, Closure $winner): array
{
    $results = [];

    foreach (BracketPlayout::play($plan, $winner)->decided as $key => $decided) {
        $results[$key] = new MatchResultData([$decided['winner'] => 1, $decided['loser'] => 2]);
    }

    return $results;
}

/**
 * @param  list<int>  $seeding
 * @param  array<int, MatchResultData>  $results
 * @param  array<int, int>  $picks
 * @param  list<int>  $awaiting
 */
function resolvedPlan(BracketPlanData $plan, array $seeding, array $results = [], array $picks = [], array $awaiting = []): BracketViewData
{
    return resolver()->execute(new ResolveBracketInput(PlanRounds::from($plan, 7), $seeding, $results, $awaiting, $picks));
}

function matchNamed(BracketViewData $view, string $name): BracketMatchViewData
{
    return array_find($view->matches, static fn (BracketMatchViewData $match): bool => $match->name === $name) ?? throw new RuntimeException("No match {$name}.");
}

it('advances the winner and drops the loser of an approved match on the next read', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput([1, 2, 3, 4, 5]));

    $view = resolvedPlan($plan, [1, 2, 3, 4, 5], [1 => new MatchResultData([4 => 2, 5 => 1])]);

    expect(matchNamed($view, 'Winners Quarterfinal')->state)->toBe(MatchState::Decided)
        ->and(matchNamed($view, 'Winners Quarterfinal')->second->isWinner)->toBeTrue()
        ->and(matchNamed($view, 'Winners Semifinal 1')->second->entryId)->toBe(5)
        ->and(matchNamed($view, 'Winners Semifinal 1')->state)->toBe(MatchState::Ready)
        ->and(matchNamed($view, 'Losers Round 2')->first->entryId)->toBe(4)
        ->and(matchNamed($view, 'Losers Round 2')->second->placeholder)->toBe('Loser of Winners Semifinal 2')
        ->and(matchNamed($view, 'Losers Round 2')->state)->toBe(MatchState::Waiting)
        ->and(matchNamed($view, 'Winners Semifinal 1')->first->hasBye)->toBeTrue()
        ->and($view->teams[4]->standing)->toBe(TeamStanding::InLosersBracket)
        ->and($view->teams[4]->nextMatch)->toBe('Losers Round 2')
        ->and($view->teams[5]->nextMatch)->toBe('Winners Semifinal 1')
        ->and($view->isComplete())->toBeFalse();
});

it('marks a match with a result that is not approved yet', function (): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput([1, 2, 3, 4]));

    $view = resolvedPlan($plan, [1, 2, 3, 4], awaiting: [1]);

    expect(matchNamed($view, 'Semifinal 1')->state)->toBe(MatchState::AwaitingApproval)
        ->and(matchNamed($view, 'Final')->first->placeholder)->toBe('Winner of Semifinal 1');
});

it('skips the reset when the winners champion wins the grand final and places the 5-team bracket', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput([1, 2, 3, 4, 5]));
    $favourites = static fn (int $first, int $second): int => $first < $second ? $first : $second;

    $view = resolvedPlan($plan, [1, 2, 3, 4, 5], playedResults($plan, $favourites));

    expect(matchNamed($view, 'Grand Final Reset')->state)->toBe(MatchState::NotNeeded)
        ->and($view->isComplete())->toBeTrue()
        ->and($view->places)->toBe([1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5])
        ->and($view->teams[1]->standing)->toBe(TeamStanding::Champion)
        ->and($view->teams[5]->standing)->toBe(TeamStanding::Eliminated);
});

it('plays the reset when the losers champion wins the grand final and never ranks by wins', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(range(1, 8)));
    $upset = static fn (int $first, int $second): int => [$first, $second] === [1, 8] ? 8 : ($first < $second ? $first : $second);
    $results = playedResults($plan, $upset);

    $beforeReset = resolvedPlan($plan, range(1, 8), array_filter($results, static fn (int $key): bool => $key <= 14, ARRAY_FILTER_USE_KEY));

    expect(matchNamed($beforeReset, 'Grand Final')->first->entryId)->toBe(2)
        ->and(matchNamed($beforeReset, 'Grand Final')->second->entryId)->toBe(1)
        ->and(matchNamed($beforeReset, 'Grand Final')->winnerEntryId)->toBe(1)
        ->and(matchNamed($beforeReset, 'Grand Final Reset')->state)->toBe(MatchState::Ready)
        ->and($beforeReset->teams[2]->standing)->toBe(TeamStanding::InLosersBracket)
        ->and($beforeReset->isComplete())->toBeFalse();

    $results[15] = new MatchResultData([2 => 1, 1 => 2]);
    $final = resolvedPlan($plan, range(1, 8), $results);

    expect($final->places[2])->toBe(1)
        ->and($final->places[1])->toBe(2)
        ->and($final->teams[1]->wins)->toBe(5)
        ->and($final->teams[2]->wins)->toBe(4);
});

it('places a single elimination bracket by the round each team went out in', function (bool $withThirdPlace): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(range(1, 8), $withThirdPlace));

    $view = resolvedPlan($plan, range(1, 8), playedResults($plan, static fn (int $first, int $second): int => $first < $second ? $first : $second));

    expect($view->places)->toBe($withThirdPlace
        ? [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 5, 7 => 5, 8 => 5]
        : [1 => 1, 2 => 2, 3 => 3, 4 => 3, 5 => 5, 6 => 5, 7 => 5, 8 => 5]);
})->with(['with the Battle for Third' => [true], 'without it' => [false]]);

it('unfolds what-if picks without an official result and labels them', function (): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput([1, 2, 3, 4]));

    $view = resolvedPlan($plan, [1, 2, 3, 4], [1 => new MatchResultData([1 => 1, 4 => 2])], [1 => 2, 2 => 2, 3 => 2]);

    expect(matchNamed($view, 'Semifinal 1')->state)->toBe(MatchState::Decided)
        ->and(matchNamed($view, 'Semifinal 2')->state)->toBe(MatchState::WhatIf)
        ->and(matchNamed($view, 'Final')->first->entryId)->toBe(1)
        ->and(matchNamed($view, 'Final')->second->entryId)->toBe(3)
        ->and(matchNamed($view, 'Final')->state)->toBe(MatchState::WhatIf)
        ->and($view->isWhatIf)->toBeTrue()
        ->and($view->places)->toBe([3 => 1, 1 => 2, 2 => 3, 4 => 3]);
});

it('ignores a what-if pick for a match whose teams are not known yet', function (): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput([1, 2, 3, 4]));

    $view = resolvedPlan($plan, [1, 2, 3, 4], picks: [3 => 1]);

    expect(matchNamed($view, 'Final')->state)->toBe(MatchState::Waiting)
        ->and($view->isWhatIf)->toBeFalse();
});

it('builds the round robin league table with draws and the head-to-head tie-break', function (): void {
    $plan = new PlanRoundRobin()->execute(new BracketPlanInput([1, 2, 3, 4]));
    $results = [
        1 => new MatchResultData([1 => 1, 4 => 2], [1 => 2000, 4 => 1000]),
        2 => new MatchResultData([2 => 1, 3 => 1], [2 => 1000, 3 => 1000]),
        3 => new MatchResultData([3 => 1, 1 => 2], [3 => 3000, 1 => 0]),
        4 => new MatchResultData([4 => 2, 2 => 1], [4 => 0, 2 => 1000]),
        5 => new MatchResultData([1 => 1, 2 => 2], [1 => 1000, 2 => 0]),
        6 => new MatchResultData([3 => 2, 4 => 1], [3 => 0, 4 => 5000]),
    ];

    $view = resolvedPlan($plan, [1, 2, 3, 4], $results);
    $table = array_map(static fn (LeagueRowData $row): string => "{$row->rank}. {$row->entryId} P{$row->played} W{$row->won} D{$row->drawn} L{$row->lost} Pts{$row->points}", $view->league);

    expect(matchNamed($view, 'Round 1, Match 2')->state)->toBe(MatchState::Drawn)
        ->and($table)->toBe([
            '1. 1 P3 W2 D0 L1 Pts6',
            '2. 2 P3 W1 D1 L1 Pts4',
            '3. 3 P3 W1 D1 L1 Pts4',
            '4. 4 P3 W1 D0 L2 Pts3',
        ])
        ->and($view->places)->toBe([1 => 1, 2 => 2, 3 => 3, 4 => 4])
        ->and($view->teams[1]->standing)->toBe(TeamStanding::Champion);
});

it('shares a league rank when teams are level on every tie-break', function (): void {
    $plan = new PlanRoundRobin()->execute(new BracketPlanInput([1, 2]));

    $view = resolvedPlan($plan, [1, 2], [1 => new MatchResultData([1 => 1, 2 => 1])]);

    expect(array_map(static fn (LeagueRowData $row): int => $row->rank, $view->league))->toBe([1, 1])
        ->and($view->places)->toBe([1 => 1, 2 => 1]);
});

/**
 * @param  Closure(int, int): ?int  $winner  The winning entry, or null for a draw
 * @param  list<int>  $skip  Plan keys left without a result
 * @return array<int, MatchResultData>
 */
function leagueResults(BracketPlanData $plan, Closure $winner, array $skip = []): array
{
    $results = [];

    foreach ($plan->matches as $match) {
        if ($match->bracket !== BracketSide::Group || in_array($match->key, $skip, true)) {
            continue;
        }

        $first = $match->first->entryId ?? 0;
        $second = $match->second->entryId ?? 0;
        $won = $winner($first, $second);
        $results[$match->key] = new MatchResultData($won === null ? [$first => 1, $second => 1] : [$won => 1, ($won === $first ? $second : $first) => 2]);
    }

    return $results;
}

it('places a double elimination bracket without a reset from the Grand Final alone', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput([1, 2, 3, 4, 5], hasGrandFinalReset: false));
    $losersChampion = static fn (int $first, int $second): int => $first === 2 || $second === 2 ? 2 : min($first, $second);

    $view = resolvedPlan($plan, [1, 2, 3, 4, 5], playedResults($plan, $losersChampion));

    expect(matchNamed($view, 'Grand Final')->winnerEntryId)->toBe(2)
        ->and($view->places[2])->toBe(1)
        ->and($view->places[1])->toBe(2)
        ->and($view->isComplete())->toBeTrue();
});

it('waits for the whole league before the final of a round robin and final has its teams', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput([1, 2, 3, 4, 5]));
    $favourites = static fn (int $first, int $second): int => min($first, $second);

    $partial = resolvedPlan($plan, [1, 2, 3, 4, 5], leagueResults($plan, $favourites, skip: [10]), awaiting: [10]);

    expect(matchNamed($partial, 'Final')->state)->toBe(MatchState::Waiting)
        ->and(matchNamed($partial, 'Final')->first->entryId)->toBeNull()
        ->and(matchNamed($partial, 'Final')->first->placeholder)->toBe('League rank 1')
        ->and(matchNamed($partial, 'Final')->second->placeholder)->toBe('League rank 2')
        ->and($partial->places)->toBe([]);

    $complete = resolvedPlan($plan, [1, 2, 3, 4, 5], leagueResults($plan, $favourites));

    expect(matchNamed($complete, 'Final')->state)->toBe(MatchState::Ready)
        ->and(matchNamed($complete, 'Final')->first->entryId)->toBe(1)
        ->and(matchNamed($complete, 'Final')->second->entryId)->toBe(2)
        ->and($complete->places)->toBe([]);
});

it('places the final winner first, the final loser second and the rest by the league table', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput([1, 2, 3, 4, 5]));
    $results = leagueResults($plan, static fn (int $first, int $second): int => min($first, $second));
    $results[11] = new MatchResultData([2 => 1, 1 => 2]);

    $view = resolvedPlan($plan, [1, 2, 3, 4, 5], $results);

    expect($view->places)->toBe([2 => 1, 1 => 2, 3 => 3, 4 => 4, 5 => 5])
        ->and(array_map(static fn (LeagueRowData $row): int => $row->entryId, $view->league))->toBe([1, 2, 3, 4, 5])
        ->and($view->teams[2]->standing)->toBe(TeamStanding::Champion)
        ->and($view->isComplete())->toBeTrue();
});

it('keeps the shared league ranks below the final', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput([1, 2, 3, 4, 5]));
    $results = leagueResults($plan, static fn (int $first, int $second): ?int => [$first, $second] === [3, 4] || [$first, $second] === [4, 3] ? null : min($first, $second));
    $results[11] = new MatchResultData([1 => 1, 2 => 2]);

    $view = resolvedPlan($plan, [1, 2, 3, 4, 5], $results);

    expect($view->places[1])->toBe(1)
        ->and($view->places[2])->toBe(2)
        ->and($view->places[3])->toBe(3)
        ->and($view->places[4])->toBe(3)
        ->and($view->places[5])->toBe(5);
});

it('waits for the league tie when more than two teams share the places in the final', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput([1, 2, 3]));
    $cycle = static fn (int $first, int $second): int => match ([min($first, $second), max($first, $second)]) {
        [1, 2] => 1,
        [2, 3] => 2,
        default => 3,
    };

    $view = resolvedPlan($plan, [1, 2, 3], leagueResults($plan, $cycle));

    expect(matchNamed($view, 'Final')->state)->toBe(MatchState::Waiting)
        ->and(matchNamed($view, 'Final')->first->placeholder)->toBe('Waiting for the league tie')
        ->and(matchNamed($view, 'Final')->first->entryId)->toBeNull()
        ->and($view->places)->toBe([]);
});

it('plays the final of a two-team league even after a drawn league match', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput([1, 2]));

    $view = resolvedPlan($plan, [1, 2], leagueResults($plan, static fn (int $first, int $second): ?int => null));

    expect(matchNamed($view, 'Final')->state)->toBe(MatchState::Ready)
        ->and([matchNamed($view, 'Final')->first->entryId, matchNamed($view, 'Final')->second->entryId])->toBe([1, 2]);
});
