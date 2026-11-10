<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Standings\DTOs\CategoryScoreData;
use App\Features\Standings\DTOs\OverallScoreData;

final readonly class ComputeOverallScores
{
    public const int FULL_SCORE_HUNDREDTHS = 10000;

    /**
     * @param  array<int, array<int, int>>  $tenthsByTeam  Category points in integer tenths keyed by team id, then category id
     * @param  array<int, CategoryWeightData>  $weights
     * @return array<int, OverallScoreData> Keyed by team id
     */
    public function execute(array $tenthsByTeam, array $weights): array
    {
        $sortedWeights = array_values($weights);

        usort($sortedWeights, static fn (CategoryWeightData $left, CategoryWeightData $right): int => $left->categoryId <=> $right->categoryId);

        $leaders = $this->leaders($tenthsByTeam, $sortedWeights);
        $scores = [];

        foreach ($tenthsByTeam as $teamId => $tenthsByCategory) {
            $scores[$teamId] = $this->score($tenthsByCategory, $sortedWeights, $leaders);
        }

        return $scores;
    }

    /**
     * @param  array<int, array<int, int>>  $tenthsByTeam
     * @param  list<CategoryWeightData>  $weights
     * @return array<int, int> The highest category points in tenths keyed by category id
     */
    private function leaders(array $tenthsByTeam, array $weights): array
    {
        $leaders = [];

        foreach ($weights as $weight) {
            $best = 0;

            foreach ($tenthsByTeam as $tenthsByCategory) {
                $best = max($best, $tenthsByCategory[$weight->categoryId] ?? 0);
            }

            $leaders[$weight->categoryId] = $best;
        }

        return $leaders;
    }

    /**
     * @param  array<int, int>  $tenthsByCategory
     * @param  list<CategoryWeightData>  $weights
     * @param  array<int, int>  $leaders
     */
    private function score(array $tenthsByCategory, array $weights, array $leaders): OverallScoreData
    {
        $total = 0;
        $categories = [];

        foreach ($weights as $weight) {
            $points = $tenthsByCategory[$weight->categoryId] ?? 0;
            $leader = $leaders[$weight->categoryId] ?? 0;
            $contribution = $this->share($weight->weightHundredths, $points, $leader);

            $categories[] = new CategoryScoreData(
                categoryId: $weight->categoryId,
                categoryName: $weight->categoryName,
                weightHundredths: $weight->weightHundredths,
                pointsTenths: $points,
                scoreHundredths: $this->share(self::FULL_SCORE_HUNDREDTHS, $points, $leader),
                contributionHundredths: $contribution,
            );

            $total += $contribution;
        }

        return new OverallScoreData($total, $categories);
    }

    private function share(int $fullHundredths, int $points, int $leader): int
    {
        if ($leader <= 0 || $points <= 0) {
            return 0;
        }

        return intdiv((2 * $fullHundredths * $points) + $leader, 2 * $leader);
    }
}
