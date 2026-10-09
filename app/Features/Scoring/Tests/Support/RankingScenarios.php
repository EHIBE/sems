<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\Enums\EntryStatus;

final class RankingScenarios
{
    private const array OUT_OF_THE_COMPETITION = [EntryStatus::Forfeit, EntryStatus::Disqualified, EntryStatus::NoShow];

    /**
     * @return list<RankingScenario>
     */
    public static function forSeed(int $seed, int $count = 10): array
    {
        $random = new SeededRandom($seed);
        $scenarios = [];

        for ($index = 0; $index < $count; $index++) {
            $scenarios[] = self::generate($random);
        }

        return $scenarios;
    }

    private static function generate(SeededRandom $random): RankingScenario
    {
        $entryCount = $random->between(1, 12);
        $statuses = [];
        $scores = [];

        for ($entryId = 1; $entryId <= $entryCount; $entryId++) {
            $statuses[$entryId] = $random->chance(75)
                ? EntryStatus::Competing
                : self::OUT_OF_THE_COMPETITION[$random->below(3)];
            $scores[$entryId] = $random->below(5);
        }

        $policy = $random->chance(50) ? ForfeitPolicy::CloseGap : ForfeitPolicy::KeepRank;

        return new RankingScenario(
            self::entries($statuses, $scores, $policy),
            self::table($random, $entryCount),
            $policy,
        );
    }

    /**
     * @param  array<int, EntryStatus>  $statuses
     * @param  array<int, int>  $scores
     * @return list<EntryResultData>
     */
    private static function entries(array $statuses, array $scores, ForfeitPolicy $policy): array
    {
        $rankedScores = $policy === ForfeitPolicy::KeepRank
            ? $scores
            : array_filter($scores, fn (int $entryId): bool => $statuses[$entryId]->isCompeting(), ARRAY_FILTER_USE_KEY);
        $ranks = self::competitionRanks($rankedScores);
        $entries = [];

        foreach ($statuses as $entryId => $status) {
            $entries[] = new EntryResultData($entryId, $status, $status->isCompeting() ? $ranks[$entryId] : null);
        }

        return $entries;
    }

    /**
     * @param  array<int, int>  $scores
     * @return array<int, int>
     */
    private static function competitionRanks(array $scores): array
    {
        $ranks = [];

        foreach ($scores as $entryId => $score) {
            $ranks[$entryId] = 1 + count(array_filter($scores, fn (int $other): bool => $other > $score));
        }

        return $ranks;
    }

    /**
     * @return array<int, int>
     */
    private static function table(SeededRandom $random, int $entryCount): array
    {
        $rows = $random->between(0, $entryCount + 2);
        $table = [];
        $tenths = $random->between(0, 300);

        for ($rank = 1; $rank <= $rows; $rank++) {
            $table[$rank] = $tenths;
            $tenths = max(0, $tenths - $random->between(0, 60));
        }

        return $table;
    }
}
