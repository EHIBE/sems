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

final readonly class PlanRoundRobin implements BracketPlanner
{
    public function execute(BracketPlanInput $input): BracketPlanData
    {
        BracketDraft::assertSeeding($input->seeding);

        $teams = array_map(PlannedSideData::entry(...), $input->seeding);

        if (count($teams) % 2 === 1) {
            $teams[] = null;
        }

        $draft = new BracketDraft;
        $size = count($teams);
        $half = intdiv($size, 2);

        for ($round = 1; $round < $size; $round++) {
            for ($index = 0; $index < $half; $index++) {
                $pair = [$teams[$index], $teams[$size - 1 - $index]];
                [$home, $away] = $index === 0 && $round % 2 === 0 ? array_reverse($pair) : $pair;

                $draft->play(BracketSide::Group, $round, $index + 1, $round, $home, $away);
            }

            $teams = [$teams[0], $teams[$size - 1], ...array_slice($teams, 1, $size - 2)];
        }

        return $draft->plan(static fn (BracketSide $bracket, int $round, int $number, int $count): string => BracketNames::league($round, $number, $count));
    }
}
