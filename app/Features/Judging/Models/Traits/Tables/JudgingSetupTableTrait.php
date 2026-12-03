<?php

declare(strict_types=1);

namespace App\Features\Judging\Models\Traits\Tables;

use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\FixedPoint;
use App\Filament\Components\Queries\JudgedEventNames;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;

trait JudgingSetupTableTrait
{
    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('event_id')
                ->label('Event')
                ->weight(FontWeight::Bold)
                ->icon(Heroicon::OutlinedStar)
                ->iconColor('gray')
                ->formatStateUsing(fn (mixed $state, JudgedEventNames $names): string => is_int($state) ? $names->name($state) : ''),
            TextColumn::make('method')
                ->label('Method')
                ->badge()
                ->formatStateUsing(static fn (mixed $state): string => self::methodLabel($state))
                ->icon(static fn (mixed $state): Heroicon => $state === JudgeMethod::Average ? Heroicon::OutlinedCalculator : Heroicon::OutlinedExclamationTriangle)
                ->color(static fn (mixed $state): string => $state === JudgeMethod::Unset ? 'warning' : 'success'),
            TextColumn::make('scale')
                ->label('Scale')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->iconColor('gray')
                ->tooltip('Minimum to maximum and the step, in points')
                ->state(static fn (JudgingSetup $record): string => self::scaleText($record))
                ->visibleFrom('md'),
            TextColumn::make('criteria_count')
                ->label('Criteria')
                ->badge()
                ->color('gray')
                ->tooltip('Number of judging criteria')
                ->visibleFrom('md'),
            TextColumn::make('active_judges_count')
                ->label('Judges')
                ->badge()
                ->icon(Heroicon::OutlinedUserGroup)
                ->color(static fn (mixed $state): string => $state === 0 ? 'warning' : 'success')
                ->tooltip('Judges assigned to this event'),
        ];
    }

    private static function methodLabel(mixed $state): string
    {
        return match ($state) {
            JudgeMethod::Average => 'Average',
            JudgeMethod::TrimmedMean => 'Trimmed mean',
            JudgeMethod::RankSum => 'Rank sum',
            default => 'Not set',
        };
    }

    private static function scaleText(JudgingSetup $record): string
    {
        $scale = $record->scale();

        if (! $scale instanceof ScaleData) {
            return 'Not set';
        }

        if ($scale->isScoredOutOfWeight) {
            return FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).' to each weight, increment '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS);
        }

        return FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).' to '.FixedPoint::toText($scale->maxThousandths, FixedPoint::THOUSANDTHS).', step '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS);
    }
}
