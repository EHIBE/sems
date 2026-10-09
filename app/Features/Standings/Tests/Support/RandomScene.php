<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\StandingEventInput;

final class RandomScene
{
    private const int MAX_EVENTS = 7;

    private const int MIN_EVENTS = 3;

    private const int CATEGORIES = 3;

    public static function input(int $seed): ComputeStandingsInput
    {
        $random = new Shuffle($seed);
        $count = $random->between(self::MIN_EVENTS, self::MAX_EVENTS);
        $events = [];

        for ($id = 1; $id <= $count; $id++) {
            $events[] = self::event($random, $id);
        }

        return Scene::input($events, self::rules($random, $count));
    }

    private static function event(Shuffle $random, int $id): StandingEventInput
    {
        $departmentIds = array_slice($random->list(array_keys(Scene::departments())), 0, $random->between(3, 5));

        return Scene::event(
            id: $id,
            placements: self::placements($random, $departmentIds),
            table: self::table($random, count($departmentIds)),
            categoryId: $random->between(1, self::CATEGORIES),
            tie: [TiePolicy::Average, TiePolicy::ShareHigher, TiePolicy::ShareLower][$random->below(3)],
            forfeit: [ForfeitPolicy::CloseGap, ForfeitPolicy::KeepRank][$random->below(2)],
        );
    }

    /**
     * @param  array<int, int>  $departmentIds
     * @return array<int, int|EntryStatus>
     */
    private static function placements(Shuffle $random, array $departmentIds): array
    {
        $placements = [];
        $rank = 0;
        $position = 0;
        $statuses = [EntryStatus::Forfeit, EntryStatus::Disqualified, EntryStatus::NoShow];

        foreach ($departmentIds as $departmentId) {
            if ($random->chance(15)) {
                $placements[$departmentId] = $statuses[$random->below(3)];

                continue;
            }

            $position++;
            $rank = $position > 1 && $random->chance(25) ? $rank : $position;
            $placements[$departmentId] = $rank;
        }

        return $placements;
    }

    /**
     * @return array<int, int>
     */
    private static function table(Shuffle $random, int $size): array
    {
        $tenths = [];
        $value = $random->between(2, 5) * 10;

        for ($rank = 1; $rank <= $size; $rank++) {
            $tenths[] = $value;
            $value = max(0, $value - ($random->chance(50) ? 0 : $random->between(1, 2) * 10));
        }

        return Scene::tenths(...$tenths);
    }

    /**
     * @return array<int, TieBreakRuleData>
     */
    private static function rules(Shuffle $random, int $eventCount): array
    {
        $specs = $random->list([
            TieRuleType::GoldCount,
            TieRuleType::SilverCount,
            TieRuleType::BronzeCount,
            TieRuleType::FewerForfeits,
            [TieRuleType::EventRank, $random->between(1, $eventCount)],
            [TieRuleType::CategoryPoints, $random->between(1, self::CATEGORIES)],
        ]);

        $chosen = array_slice($specs, 0, $random->between(0, 6));

        if ($random->chance(30)) {
            $chosen[] = TieRuleType::Manual;
        }

        return Scene::rules(TieRuleType::TotalPoints, ...$chosen);
    }
}
