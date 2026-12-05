<?php

declare(strict_types=1);

use App\Features\Scoring\Actions\Engines\PlanDoubleElimination;
use App\Features\Scoring\Actions\Engines\PlanRoundRobin;
use App\Features\Scoring\Actions\Engines\PlanRoundRobinFinal;
use App\Features\Scoring\Actions\Engines\PlanSingleElimination;
use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\PlannedMatchData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Support\BracketDraft;
use App\Features\Scoring\Tests\Support\BracketPlayout;
use Tests\Support\Thrown;

/**
 * @return list<int>
 */
function bracketSeeding(int $count): array
{
    return range(101, 100 + $count);
}

/**
 * @return array<string, Closure(int, int): int>
 */
function bracketOutcomes(): array
{
    return [
        'favourites' => static fn (int $first, int $second): int => $first < $second ? $first : $second,
        'second side' => static fn (int $first, int $second): int => $second,
        'mixed' => static fn (int $first, int $second): int => ($first + $second) % 3 === 0 ? min($first, $second) : max($first, $second),
    ];
}

function sideText(PlannedSideData $side): string
{
    if ($side->entryId !== null) {
        return 'seed '.($side->entryId - 100);
    }

    if ($side->leagueRank !== null) {
        return 'League rank '.$side->leagueRank;
    }

    return ucfirst((string) $side->sourceOutcome?->value).' of '.$side->sourceKey;
}

/**
 * @return list<string>
 */
function bracketShape(BracketPlanData $plan): array
{
    return array_map(
        static fn (PlannedMatchData $match): string => "{$match->key} {$match->name}: ".sideText($match->first).' v '.sideText($match->second).($match->isConditional ? ' (if needed)' : ''),
        $plan->matches,
    );
}

function assertWellFormed(BracketPlanData $plan): void
{
    $teamsPerRound = [];

    foreach ($plan->matches as $index => $match) {
        expect($match->key)->toBe($index + 1);

        foreach ([$match->first, $match->second] as $side) {
            if ($side->sourceKey !== null) {
                expect($side->sourceKey)->toBeLessThan($match->key);

                continue;
            }

            $round = $match->bracket->value.':'.$match->bracketRound;
            expect($teamsPerRound[$round] ?? [])->not->toContain($side->entryId);
            $teamsPerRound[$round][] = $side->entryId;
        }
    }

    $placements = array_map(static fn (PlannedMatchData $match): string => "{$match->bracket->value}:{$match->bracketRound}:{$match->bracketPosition}", $plan->matches);
    expect(array_unique($placements))->toHaveCount(count($placements));
}

function winnersRounds(BracketPlanData $plan): int
{
    $rounds = array_map(static fn (PlannedMatchData $match): int => $match->bracketRound, array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->bracket === BracketSide::Winners));

    return max([0, ...$rounds]);
}

it('places seeds so the top two meet only in the final', function (): void {
    expect(BracketDraft::seedSlots(8))->toBe([1, 8, 4, 5, 2, 7, 3, 6])
        ->and(BracketDraft::seedSlots(16))->toBe([1, 16, 8, 9, 4, 13, 5, 12, 2, 15, 7, 10, 3, 14, 6, 11])
        ->and(BracketDraft::bracketSize(5))->toBe(8)
        ->and(BracketDraft::bracketSize(8))->toBe(8)
        ->and(BracketDraft::bracketSize(2))->toBe(2);
});

it('plans a single elimination bracket of n minus one matches with byes on the top seeds', function (int $count): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));
    $size = BracketDraft::bracketSize($count);
    $byes = [];

    foreach ($plan->matches as $match) {
        foreach ([$match->first, $match->second] as $side) {
            if ($match->bracketRound === 2 && $side->entryId !== null) {
                $byes[] = $side->entryId;
            }
        }
    }

    sort($byes);

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount($count - 1)
        ->and(winnersRounds($plan))->toBe((int) ceil(log($count, 2)))
        ->and($byes)->toBe(array_slice(bracketSeeding($count), 0, $size - $count));

    foreach (bracketOutcomes() as $outcome) {
        $playout = BracketPlayout::play($plan, $outcome);
        $unbeaten = array_diff(bracketSeeding($count), array_keys($playout->losses));

        expect($playout->played())->toBe($count - 1)
            ->and($unbeaten)->toHaveCount(1)
            ->and(array_unique(array_values($playout->losses)))->toBe([1]);
    }
})->with(range(2, 16));

it('adds the Battle for Third between the semifinal losers when asked', function (int $count): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(bracketSeeding($count), withThirdPlace: true));
    $third = array_values(array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->bracket === BracketSide::ThirdPlace));
    $final = $plan->matches[count($plan->matches) - 1];

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount($count)
        ->and($third)->toHaveCount(1)
        ->and($third[0]->name)->toBe('Battle for Third')
        ->and($third[0]->first->sourceOutcome?->value)->toBe('loser')
        ->and($third[0]->second->sourceOutcome?->value)->toBe('loser')
        ->and($final->name)->toBe('Final');
})->with(range(4, 16));

it('leaves the Battle for Third out when a bracket has only one semifinal', function (int $count): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(bracketSeeding($count), withThirdPlace: true));

    expect($plan->matches)->toHaveCount($count - 1);
})->with([2, 3]);

it('plans the 8-team single elimination reference bracket', function (): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(bracketSeeding(8), withThirdPlace: true));

    expect(bracketShape($plan))->toBe([
        '1 Quarterfinal 1: seed 1 v seed 8',
        '2 Quarterfinal 2: seed 4 v seed 5',
        '3 Quarterfinal 3: seed 2 v seed 7',
        '4 Quarterfinal 4: seed 3 v seed 6',
        '5 Semifinal 1: Winner of 1 v Winner of 2',
        '6 Semifinal 2: Winner of 3 v Winner of 4',
        '7 Battle for Third: Loser of 5 v Loser of 6',
        '8 Final: Winner of 5 v Winner of 6',
    ]);
});

it('plans a double elimination bracket of 2n minus 1 matches where every team but the champion loses twice', function (int $count): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));
    $size = BracketDraft::bracketSize($count);
    $losersRounds = array_unique(array_map(static fn (PlannedMatchData $match): int => $match->bracketRound, array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->bracket === BracketSide::Losers)));
    $conditional = array_values(array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->isConditional));

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount(2 * $count - 1)
        ->and(winnersRounds($plan))->toBe((int) ceil(log($count, 2)))
        ->and(count($losersRounds))->toBeLessThanOrEqual(2 * ((int) log($size, 2) - 1))
        ->and($conditional)->toHaveCount(1)
        ->and($conditional[0]->name)->toBe('Grand Final Reset');

    foreach (bracketOutcomes() as $outcome) {
        $playout = BracketPlayout::play($plan, $outcome);
        $champions = array_filter(bracketSeeding($count), static fn (int $entry): bool => ($playout->losses[$entry] ?? 0) < 2);
        $eliminated = array_diff(bracketSeeding($count), $champions);

        expect($champions)->toHaveCount(1)
            ->and(array_map(static fn (int $entry): int => $playout->losses[$entry], array_values($eliminated)))->each->toBe(2)
            ->and($playout->played())->toBe($playout->skipped === [] ? 2 * $count - 1 : 2 * $count - 2);
    }
})->with(range(2, 16));

it('plans no Grand Final Reset when the event turns it off, so the Grand Final alone decides first and second', function (int $count): void {
    $withReset = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count), hasGrandFinalReset: false));
    $last = array_last($plan->matches) ?? throw new RuntimeException('No match.');

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount(2 * $count - 2)
        ->and(array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->isConditional))->toBe([])
        ->and(array_filter($plan->matches, static fn (PlannedMatchData $match): bool => $match->name === 'Grand Final Reset'))->toBe([])
        ->and($last->name)->toBe('Grand Final')
        ->and(bracketShape($plan))->toBe(array_slice(bracketShape($withReset), 0, -1));

    foreach (bracketOutcomes() as $outcome) {
        $playout = BracketPlayout::play($plan, $outcome);
        $grandFinal = $playout->decided[$last->key];

        expect($playout->skipped)->toBe([])
            ->and($playout->played())->toBe(2 * $count - 2)
            ->and($playout->losses[$grandFinal['winner']] ?? 0)->toBeLessThan(2);
    }
})->with([2, 3, 4, 5, 8, 16]);

it('keeps the reset bracket unchanged when the event leaves the reset on', function (int $count): void {
    $default = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));
    $explicit = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count), hasGrandFinalReset: true));

    expect($explicit)->toEqual($default)
        ->and((array_last($explicit->matches) ?? throw new RuntimeException('No match.'))->name)->toBe('Grand Final Reset');
})->with([2, 3, 4, 5, 8, 16]);

it('plans the 5-team double elimination reference bracket without a reset', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding(5), hasGrandFinalReset: false));

    expect(bracketShape($plan))->toBe([
        '1 Winners Quarterfinal: seed 4 v seed 5',
        '2 Winners Semifinal 2: seed 2 v seed 3',
        '3 Winners Semifinal 1: seed 1 v Winner of 1',
        '4 Losers Round 2: Loser of 1 v Loser of 2',
        '5 Winners Final: Winner of 3 v Winner of 2',
        '6 Losers Semifinal: Winner of 4 v Loser of 3',
        '7 Losers Final: Winner of 6 v Loser of 5',
        '8 Grand Final: Winner of 5 v Winner of 7',
    ]);
});

it('skips the reset when the winners bracket champion wins the grand final', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding(8)));

    $favourites = BracketPlayout::play($plan, bracketOutcomes()['favourites']);

    expect($favourites->skipped)->toBe([15])
        ->and($favourites->played())->toBe(14);
});

it('plans the 5-team double elimination reference bracket with three byes and one opening match', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding(5)));

    expect(bracketShape($plan))->toBe([
        '1 Winners Quarterfinal: seed 4 v seed 5',
        '2 Winners Semifinal 2: seed 2 v seed 3',
        '3 Winners Semifinal 1: seed 1 v Winner of 1',
        '4 Losers Round 2: Loser of 1 v Loser of 2',
        '5 Winners Final: Winner of 3 v Winner of 2',
        '6 Losers Semifinal: Winner of 4 v Loser of 3',
        '7 Losers Final: Winner of 6 v Loser of 5',
        '8 Grand Final: Winner of 5 v Winner of 7',
        '9 Grand Final Reset: Winner of 8 v Loser of 8 (if needed)',
    ]);
});

it('plans the 8-team double elimination reference bracket with crossed drops', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding(8)));

    expect(bracketShape($plan))->toBe([
        '1 Winners Quarterfinal 1: seed 1 v seed 8',
        '2 Winners Quarterfinal 2: seed 4 v seed 5',
        '3 Winners Quarterfinal 3: seed 2 v seed 7',
        '4 Winners Quarterfinal 4: seed 3 v seed 6',
        '5 Winners Semifinal 1: Winner of 1 v Winner of 2',
        '6 Winners Semifinal 2: Winner of 3 v Winner of 4',
        '7 Losers Round 1, Match 1: Loser of 1 v Loser of 2',
        '8 Losers Round 1, Match 2: Loser of 3 v Loser of 4',
        '9 Losers Round 2, Match 1: Winner of 7 v Loser of 6',
        '10 Losers Round 2, Match 2: Winner of 8 v Loser of 5',
        '11 Winners Final: Winner of 5 v Winner of 6',
        '12 Losers Semifinal: Winner of 9 v Winner of 10',
        '13 Losers Final: Winner of 12 v Loser of 11',
        '14 Grand Final: Winner of 11 v Winner of 13',
        '15 Grand Final Reset: Winner of 14 v Loser of 14 (if needed)',
    ]);
});

it('plans a round robin where every pair meets once and nobody plays twice in a round', function (int $count): void {
    $plan = new PlanRoundRobin()->execute(new BracketPlanInput(bracketSeeding($count)));
    $pairs = [];
    $home = [];
    $away = [];
    $rounds = [];

    foreach ($plan->matches as $match) {
        $pair = [$match->first->entryId, $match->second->entryId];
        sort($pair);
        $pairs[] = implode('-', $pair);
        $rounds[$match->bracketRound] = ($rounds[$match->bracketRound] ?? 0) + 1;
        $home[$match->first->entryId ?? 0] = ($home[$match->first->entryId ?? 0] ?? 0) + 1;
        $away[$match->second->entryId ?? 0] = ($away[$match->second->entryId ?? 0] ?? 0) + 1;
    }

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount(intdiv($count * ($count - 1), 2))
        ->and(array_unique($pairs))->toHaveCount(count($pairs))
        ->and($rounds)->toHaveCount($count % 2 === 0 ? $count - 1 : $count)
        ->and(array_unique(array_values($rounds)))->toBe([intdiv($count, 2)]);

    foreach (bracketSeeding($count) as $entry) {
        expect(abs(($home[$entry] ?? 0) - ($away[$entry] ?? 0)))->toBeLessThanOrEqual(1);
    }
})->with(range(2, 16));

it('names round robin matches by round', function (): void {
    $plan = new PlanRoundRobin()->execute(new BracketPlanInput(bracketSeeding(4)));

    expect(bracketShape($plan))->toBe([
        '1 Round 1, Match 1: seed 1 v seed 4',
        '2 Round 1, Match 2: seed 2 v seed 3',
        '3 Round 2, Match 1: seed 3 v seed 1',
        '4 Round 2, Match 2: seed 4 v seed 2',
        '5 Round 3, Match 1: seed 1 v seed 2',
        '6 Round 3, Match 2: seed 3 v seed 4',
    ]);
});

it('refuses a seeding every planner cannot build', function (BracketPlanner $planner, string $case): void {
    $seeding = match ($case) {
        'no team' => [],
        'one team' => [101],
        'a team twice' => [101, 102, 101],
        default => range(1, 65),
    };

    expect(Thrown::by(fn (): BracketPlanData => $planner->execute(new BracketPlanInput($seeding)), InvalidBracketException::class))
        ->toBeInstanceOf(InvalidBracketException::class);
})->with([
    'single elimination' => [new PlanSingleElimination],
    'double elimination' => [new PlanDoubleElimination],
    'round robin' => [new PlanRoundRobin],
    'round robin and final' => [new PlanRoundRobinFinal(new PlanRoundRobin)],
])->with([
    'no team',
    'one team',
    'a team twice',
    'over 64 teams',
]);

it('plans the same bracket for the same seeding', function (BracketPlanner $planner): void {
    $input = new BracketPlanInput([105, 101, 109, 103, 102, 108, 104]);

    expect(bracketShape($planner->execute($input)))->toBe(bracketShape($planner->execute($input)));
})->with([
    'single elimination' => [new PlanSingleElimination],
    'double elimination' => [new PlanDoubleElimination],
    'round robin' => [new PlanRoundRobin],
    'round robin and final' => [new PlanRoundRobinFinal(new PlanRoundRobin)],
]);

it('plans the largest double elimination bracket within the limit', function (): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding(64)));

    assertWellFormed($plan);
    expect($plan->matches)->toHaveCount(127);
});

it('plans a round robin and final as the full league plus one final between league ranks 1 and 2', function (int $count): void {
    $league = new PlanRoundRobin()->execute(new BracketPlanInput(bracketSeeding($count)));
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput(bracketSeeding($count)));
    $final = array_last($plan->matches) ?? throw new RuntimeException('No match.');

    expect($plan->matches)->toHaveCount(intdiv($count * ($count - 1), 2) + 1)
        ->and(array_slice($plan->matches, 0, -1))->toEqual($league->matches)
        ->and($final->key)->toBe(count($plan->matches))
        ->and($final->name)->toBe('Final')
        ->and($final->bracket)->toBe(BracketSide::Final)
        ->and($final->bracketRound)->toBe(max([0, ...array_map(static fn (PlannedMatchData $match): int => $match->bracketRound, $league->matches)]) + 1)
        ->and($final->isConditional)->toBeFalse()
        ->and([$final->first->leagueRank, $final->second->leagueRank])->toBe([1, 2])
        ->and([$final->first->entryId, $final->second->entryId, $final->first->sourceKey])->toBe([null, null, null]);
})->with([2, 3, 4, 5, 6]);

it('plans the 5-team round robin and final with ten league matches in five rounds and one final', function (): void {
    $plan = new PlanRoundRobinFinal(new PlanRoundRobin)->execute(new BracketPlanInput(bracketSeeding(5)));
    $rounds = [];

    foreach ($plan->matches as $match) {
        $rounds[$match->bracket->value.':'.$match->bracketRound] = ($rounds[$match->bracket->value.':'.$match->bracketRound] ?? 0) + 1;
    }

    expect($rounds)->toBe(['group:1' => 2, 'group:2' => 2, 'group:3' => 2, 'group:4' => 2, 'group:5' => 2, 'final:6' => 1])
        ->and($plan->matches[10]->name)->toBe('Final');
});

/**
 * @return list<string>
 */
function bracketSequence(BracketPlanData $plan): array
{
    return array_map(static fn (PlannedMatchData $match): string => sideText($match->first).' v '.sideText($match->second), $plan->matches);
}

it('plays the games whose two sides are known before the games waiting on a result in a single elimination bracket', function (int $count, array $sequence): void {
    $plan = new PlanSingleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));

    assertWellFormed($plan);
    expect(bracketSequence($plan))->toBe($sequence);
})->with([
    '4 teams' => [4, ['seed 1 v seed 4', 'seed 2 v seed 3', 'Winner of 1 v Winner of 2']],
    '5 teams' => [5, ['seed 4 v seed 5', 'seed 2 v seed 3', 'seed 1 v Winner of 1', 'Winner of 3 v Winner of 2']],
    '6 teams' => [6, ['seed 4 v seed 5', 'seed 3 v seed 6', 'seed 1 v Winner of 1', 'seed 2 v Winner of 2', 'Winner of 3 v Winner of 4']],
    '8 teams' => [8, ['seed 1 v seed 8', 'seed 4 v seed 5', 'seed 2 v seed 7', 'seed 3 v seed 6', 'Winner of 1 v Winner of 2', 'Winner of 3 v Winner of 4', 'Winner of 5 v Winner of 6']],
]);

it('plays the games whose two sides are known before the games waiting on a result in a double elimination bracket', function (int $count, array $sequence): void {
    $plan = new PlanDoubleElimination()->execute(new BracketPlanInput(bracketSeeding($count)));

    assertWellFormed($plan);
    expect(bracketSequence($plan))->toBe($sequence);
})->with([
    '4 teams' => [4, ['seed 1 v seed 4', 'seed 2 v seed 3', 'Winner of 1 v Winner of 2', 'Loser of 1 v Loser of 2', 'Winner of 4 v Loser of 3', 'Winner of 3 v Winner of 5', 'Winner of 6 v Loser of 6']],
    '5 teams' => [5, ['seed 4 v seed 5', 'seed 2 v seed 3', 'seed 1 v Winner of 1', 'Loser of 1 v Loser of 2', 'Winner of 3 v Winner of 2', 'Winner of 4 v Loser of 3', 'Winner of 6 v Loser of 5', 'Winner of 5 v Winner of 7', 'Winner of 8 v Loser of 8']],
    '6 teams' => [6, ['seed 4 v seed 5', 'seed 3 v seed 6', 'seed 1 v Winner of 1', 'seed 2 v Winner of 2', 'Loser of 1 v Loser of 4', 'Loser of 2 v Loser of 3', 'Winner of 3 v Winner of 4', 'Winner of 5 v Winner of 6', 'Winner of 8 v Loser of 7', 'Winner of 7 v Winner of 9', 'Winner of 10 v Loser of 10']],
    '8 teams' => [8, ['seed 1 v seed 8', 'seed 4 v seed 5', 'seed 2 v seed 7', 'seed 3 v seed 6', 'Winner of 1 v Winner of 2', 'Winner of 3 v Winner of 4', 'Loser of 1 v Loser of 2', 'Loser of 3 v Loser of 4', 'Winner of 7 v Loser of 6', 'Winner of 8 v Loser of 5', 'Winner of 5 v Winner of 6', 'Winner of 9 v Winner of 10', 'Winner of 12 v Loser of 11', 'Winner of 11 v Winner of 13', 'Winner of 14 v Loser of 14']],
]);
