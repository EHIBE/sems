<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\AwardData;

final class AwardFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function from(int $editionId, array $state): AwardData
    {
        $event = $state['event_id'] ?? null;
        $placePoints = [];
        $segmentWeights = [];

        foreach (is_array($state['places'] ?? null) ? $state['places'] : [] as $place) {
            $placePoints[] = self::tenths(is_array($place) ? ($place['points'] ?? null) : null);
        }

        foreach (is_array($state['segments'] ?? null) ? $state['segments'] : [] as $segment) {
            $segmentId = is_array($segment) ? FormValues::integer($segment['event_id'] ?? null) : 0;
            $segmentWeights[$segmentId] = WeightFormat::parse(is_array($segment) ? ($segment['weight'] ?? null) : null) ?? -1;
        }

        return new AwardData(
            editionId: $editionId,
            eventId: is_numeric($event) ? (int) $event : null,
            title: FormValues::text($state['title'] ?? null),
            pointsTenths: self::tenths($state['points'] ?? null),
            placePoints: $placePoints,
            segmentWeights: $segmentWeights,
        );
    }

    private static function tenths(mixed $points): int
    {
        return is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? -1) : -1;
    }
}
