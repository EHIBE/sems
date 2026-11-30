<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\DeductionReportData;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final class DeductionReportFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function from(int $editionId, array $state): DeductionReportData
    {
        $points = $state['points'] ?? null;
        $round = $state['round_id'] ?? null;

        return new DeductionReportData(
            editionId: $editionId,
            eventId: FormValues::integer($state['event_id'] ?? null),
            teamId: FormValues::integer($state['team_id'] ?? null),
            roundId: is_numeric($round) ? (int) $round : null,
            pointsTenths: is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? -1) : -1,
            guidelineArticle: FormValues::text($state['guideline_article'] ?? null),
            note: FormValues::text($state['note'] ?? null),
            occurredAt: self::moment($state['occurred_at'] ?? null),
            photos: FormValues::photoList($state['photos'] ?? null),
        );
    }

    private static function moment(mixed $value): CarbonImmutable
    {
        $text = FormValues::text($value);

        if ($text === '') {
            return new CarbonImmutable('9999-12-31 23:59:59', 'UTC');
        }

        try {
            return CarbonImmutable::parse($text, 'UTC')->utc();
        } catch (InvalidFormatException) {
            return new CarbonImmutable('9999-12-31 23:59:59', 'UTC');
        }
    }
}
