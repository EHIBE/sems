<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Support\BracketDraft;
use App\Features\Scoring\Support\BracketNames;

final readonly class PlanSingleElimination implements BracketPlanner
{
    public function execute(BracketPlanInput $input): BracketPlanData
    {
        BracketDraft::assertSeeding($input->seeding);

        $draft = new BracketDraft;
        $winners = $draft->winnersBracket($input->seeding, BracketSide::Winners, static fn (int $round): int => $round * 2);
        $rounds = $winners['rounds'];
        $semifinalLosers = $rounds >= 2 ? $winners['losers'][$rounds - 2] : [];

        if ($input->withThirdPlace && count(array_filter($semifinalLosers, static fn (?PlannedSideData $loser): bool => $loser instanceof PlannedSideData)) === 2) {
            $draft->play(BracketSide::ThirdPlace, 1, 1, $rounds * 2 - 1, $semifinalLosers[0], $semifinalLosers[1]);
        }

        return $draft->plan(static fn (BracketSide $bracket, int $round, int $number, int $count): string => $bracket === BracketSide::ThirdPlace
            ? 'Battle for Third'
            : BracketNames::knockout('', $rounds - $round, $round, $number, $count));
    }
}
