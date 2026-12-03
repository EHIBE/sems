<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AdditionRankingData;
use App\Features\Standings\DTOs\AdditionRankingRowData;

final class AdditionFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function from(int $editionId, array $state): AdditionData
    {
        $note = FormValues::text($state['note'] ?? null);

        return new AdditionData(
            editionId: $editionId,
            teamId: FormValues::integer($state['team_id'] ?? null),
            pointsTenths: self::tenths($state['points'] ?? null),
            title: FormValues::text($state['title'] ?? null),
            awardedOn: FormValues::text($state['awarded_on'] ?? null),
            eventId: self::optionalInteger($state['event_id'] ?? null),
            place: self::optionalInteger($state['place'] ?? null),
            note: $note === '' ? null : $note,
        );
    }

    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function ranking(int $editionId, array $state): AdditionRankingData
    {
        $rows = [];
        $samePoints = $state['same_points'] ?? null;
        $hasSamePoints = $samePoints !== null && $samePoints !== '';

        foreach (is_array($state['rows'] ?? null) ? $state['rows'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = new AdditionRankingRowData(
                teamId: FormValues::integer($row['team_id'] ?? null),
                place: self::optionalInteger($row['place'] ?? null),
                pointsTenths: self::tenths($hasSamePoints ? $samePoints : $row['points'] ?? null),
            );
        }

        return new AdditionRankingData(
            editionId: $editionId,
            title: FormValues::text($state['title'] ?? null),
            awardedOn: FormValues::text($state['awarded_on'] ?? null),
            rows: $rows,
        );
    }

    private static function tenths(mixed $points): int
    {
        return is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? 0) : 0;
    }

    private static function optionalInteger(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : FormValues::integer($value);
    }
}
