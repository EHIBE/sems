<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\Enums\DayStatus;

final readonly class DayPointsText
{
    public static function forPosting(DayPointsData $data, string $editionName, string $timezone): string
    {
        $lines = [$editionName.': '.$data->dayLabel().' points', self::statusLine($data, $timezone), ''];

        foreach ($data->rows as $row) {
            $lines[] = $row->rank.'. '.$row->teamCode.' '.$row->squadName.': '.self::signed($row->dayTenths).' today, '.PointsText::fromTenths($row->runningTenths).' total';
        }

        return implode("\n", $lines);
    }

    public static function statusLine(DayPointsData $data, string $timezone): string
    {
        return match ($data->status) {
            DayStatus::Final => 'Final as of '.($data->finalAt?->setTimezone($timezone)->format('j M Y H:i') ?? '').' Manila time',
            DayStatus::Provisional => 'Provisional, still open: '.implode(', ', $data->openEvents),
            DayStatus::NoEvents => 'No scored events on this day',
        };
    }

    private static function signed(int $tenths): string
    {
        return ($tenths > 0 ? '+' : '').PointsText::fromTenths($tenths);
    }
}
