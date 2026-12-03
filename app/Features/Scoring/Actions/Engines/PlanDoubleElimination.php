<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Support\BracketDraft;
use App\Features\Scoring\Support\BracketNames;

final readonly class PlanDoubleElimination implements BracketPlanner
{
    public function execute(BracketPlanInput $input): BracketPlanData
    {
        BracketDraft::assertSeeding($input->seeding);

        $draft = new BracketDraft;
        $winners = $draft->winnersBracket($input->seeding, BracketSide::Winners, static fn (int $round): int => $round === 1 ? 1 : 3 * ($round - 1) - 1);
        $rounds = $winners['rounds'];
        $losersChampion = $this->losersBracket($draft, $winners['losers'], $rounds);
        $finalStage = 3 * $rounds + 1;

        [, $grandFinalLoser] = $draft->play(BracketSide::GrandFinal, 1, 1, $finalStage, $winners['champion'], $losersChampion);

        if ($input->hasGrandFinalReset && $grandFinalLoser instanceof PlannedSideData && $grandFinalLoser->sourceKey !== null) {
            $draft->play(BracketSide::GrandFinal, 2, 1, $finalStage + 1, PlannedSideData::source($grandFinalLoser->sourceKey, SideOutcome::Winner), $grandFinalLoser, isConditional: true);
        }

        $losersRounds = 2 * ($rounds - 1);

        return $draft->plan(static fn (BracketSide $bracket, int $round, int $number, int $count): string => match ($bracket) {
            BracketSide::GrandFinal => $round === 1 ? 'Grand Final' : 'Grand Final Reset',
            BracketSide::Losers => BracketNames::losers($losersRounds - $round, $round, $number, $count),
            default => BracketNames::knockout('Winners ', $rounds - $round, $round, $number, $count),
        });
    }

    /**
     * @param  list<list<PlannedSideData|null>>  $winnersLosers  The losers of each winners round, in bracket order
     */
    private function losersBracket(BracketDraft $draft, array $winnersLosers, int $winnersRounds): ?PlannedSideData
    {
        if ($winnersRounds === 1) {
            return $winnersLosers[0][0];
        }

        $survivors = $this->minorRound($draft, $winnersLosers[0], 1);

        for ($drop = 1; $drop < $winnersRounds; $drop++) {
            $drops = $drop % 2 === 1 ? array_reverse($winnersLosers[$drop]) : $winnersLosers[$drop];
            $majorRound = 2 * $drop;
            $next = [];

            foreach ($survivors as $index => $survivor) {
                [$next[]] = $draft->play(BracketSide::Losers, $majorRound, $index + 1, $this->stage($majorRound), $survivor, $drops[$index]);
            }

            $survivors = $drop < $winnersRounds - 1 ? $this->minorRound($draft, $next, $majorRound + 1) : $next;
        }

        return $survivors[0];
    }

    /**
     * @param  list<PlannedSideData|null>  $feeds
     * @return list<PlannedSideData|null>
     */
    private function minorRound(BracketDraft $draft, array $feeds, int $round): array
    {
        $survivors = [];
        $counter = count($feeds);

        for ($index = 0; $index < $counter; $index += 2) {
            [$survivors[]] = $draft->play(BracketSide::Losers, $round, intdiv($index, 2) + 1, $this->stage($round), $feeds[$index], $feeds[$index + 1]);
        }

        return $survivors;
    }

    private function stage(int $losersRound): int
    {
        return $losersRound % 2 === 1 ? 3 * intdiv($losersRound + 1, 2) : 3 * intdiv($losersRound, 2) + 1;
    }
}
