<?php

declare(strict_types=1);

namespace App\Features\Editions\Enums;

enum TieRuleType: string
{
    case TotalPoints = 'total_points';
    case GoldCount = 'gold_count';
    case SilverCount = 'silver_count';
    case BronzeCount = 'bronze_count';
    case EventRank = 'event_rank';
    case CategoryPoints = 'category_points';
    case FewerForfeits = 'fewer_forfeits';
    case Manual = 'manual';

    public function needsEvent(): bool
    {
        return $this === self::EventRank;
    }

    public function needsCategory(): bool
    {
        return $this === self::CategoryPoints;
    }
}
