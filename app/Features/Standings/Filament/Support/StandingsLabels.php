<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\PointsText;

final class StandingsLabels
{
    public static function view(StandingView $view): string
    {
        return match ($view) {
            StandingView::Official => 'Official',
            StandingView::Projected => 'Projected',
            StandingView::Released => 'Released',
        };
    }

    public static function status(EntryStatus $status): string
    {
        return match ($status) {
            EntryStatus::Competing => 'Competed',
            EntryStatus::Forfeit => 'Forfeit',
            EntryStatus::Disqualified => 'Disqualified',
            EntryStatus::NoShow => 'No show',
        };
    }

    public static function medal(Medal $medal): string
    {
        return match ($medal) {
            Medal::Gold => 'gold',
            Medal::Silver => 'silver',
            Medal::Bronze => 'bronze',
        };
    }

    public static function line(EventPointsLineData $line): string
    {
        $points = PointsText::fromTenths($line->pointsTenths).' points';

        if ($line->displayedRank === null) {
            return $line->eventName.': '.self::status($line->status).', '.$points;
        }

        $medal = $line->medal instanceof Medal ? ', '.self::medal($line->medal) : '';

        return $line->eventName.': rank '.$line->displayedRank.', '.$points.$medal;
    }
}
