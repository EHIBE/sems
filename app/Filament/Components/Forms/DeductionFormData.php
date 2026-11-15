<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\DeductionData;

final class DeductionFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function from(int $editionId, array $state): DeductionData
    {
        $points = $state['points'] ?? null;

        return new DeductionData(
            editionId: $editionId,
            eventId: FormValues::integer($state['event_id'] ?? null),
            teamId: FormValues::integer($state['team_id'] ?? null),
            pointsTenths: is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? 0) : 0,
            reason: FormValues::text($state['reason'] ?? null),
        );
    }
}
