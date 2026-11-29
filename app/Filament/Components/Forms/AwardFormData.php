<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\AwardData;

final class AwardFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function from(int $editionId, array $state): AwardData
    {
        $points = $state['points'] ?? null;

        return new AwardData(
            editionId: $editionId,
            eventId: FormValues::integer($state['event_id'] ?? null),
            title: FormValues::text($state['title'] ?? null),
            pointsTenths: is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? -1) : -1,
        );
    }
}
