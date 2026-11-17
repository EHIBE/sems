<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\CategoryScoreData;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\PercentText;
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

    public static function score(StandingRowData $row): string
    {
        return $row->scoreHundredths === null
            ? PointsText::fromTenths($row->totalPointsTenths).' points'
            : PercentText::fromHundredths($row->scoreHundredths).' %';
    }

    public static function category(CategoryScoreData $score): string
    {
        return $score->categoryName.' (weight '.PercentText::fromHundredths($score->weightHundredths).' %): '
            .PointsText::fromTenths($score->pointsTenths).' points, category score '
            .PercentText::fromHundredths($score->scoreHundredths).' %, adds '
            .PercentText::fromHundredths($score->contributionHundredths).' %';
    }

    /**
     * @return list<string> One line per awarded day, oldest first
     */
    public static function additions(StandingRowData $row): array
    {
        $lines = [];

        foreach ($row->additionsByDay as $day => $tenths) {
            $lines[] = $day.': +'.PointsText::fromTenths($tenths);
        }

        return $lines;
    }

    public static function line(EventPointsLineData $line): string
    {
        $points = PointsText::fromTenths($line->pointsTenths).' points';

        if ($line->deductedTenths !== 0) {
            $points .= ', less '.PointsText::fromTenths($line->deductedTenths).' = '.PointsText::fromTenths($line->adjustedTenths());
        }

        if ($line->displayedRank === null) {
            return $line->eventName.': '.self::status($line->status).', '.$points;
        }

        $medal = $line->medal instanceof Medal ? ', '.self::medal($line->medal) : '';

        return $line->eventName.': rank '.$line->displayedRank.', '.$points.$medal;
    }
}
