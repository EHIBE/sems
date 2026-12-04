<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionTarget;
use App\Features\Standings\Enums\ReportDirection;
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
        $directionState = $state['direction'] ?? null;
        $direction = $directionState instanceof ReportDirection ? $directionState : (ReportDirection::tryFrom(FormValues::text($directionState)) ?? ReportDirection::Deduction);
        $kindState = $direction->isAddition() ? DeductionKind::Fixed : ($state['kind'] ?? null);
        $kind = $kindState instanceof DeductionKind ? $kindState : (DeductionKind::tryFrom(FormValues::text($kindState)) ?? DeductionKind::Fixed);
        $targetState = $state['target'] ?? null;
        $isCategory = ! $direction->isAddition() && ($targetState instanceof DeductionTarget ? $targetState : DeductionTarget::tryFrom(FormValues::text($targetState))) === DeductionTarget::Category;

        return new DeductionReportData(
            editionId: $editionId,
            eventId: $isCategory || ($direction->isAddition() && ! is_numeric($state['event_id'] ?? null)) ? null : FormValues::integer($state['event_id'] ?? null),
            teamId: FormValues::integer($state['team_id'] ?? null),
            roundId: ! $isCategory && ! $direction->isAddition() && is_numeric($round) ? (int) $round : null,
            pointsTenths: $kind->isPercent() ? 0 : (is_string($points) || is_int($points) || is_float($points) ? (PointsFormat::parse($points) ?? -1) : -1),
            guidelineArticle: FormValues::text($state['guideline_article'] ?? null),
            note: FormValues::text($state['note'] ?? null),
            occurredAt: self::moment($state['occurred_at'] ?? null),
            photos: FormValues::photoList($state['photos'] ?? null),
            kind: $kind,
            percentHundredths: $kind->isPercent() ? (WeightFormat::parse($state['percent'] ?? null) ?? -1) : null,
            categoryId: $isCategory ? FormValues::integer($state['category_id'] ?? null) : null,
            direction: $direction,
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
