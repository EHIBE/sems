<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Traits\Tables;

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

trait EditionTableTrait
{
    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Edition $record): string => $record->starts_on->format('d M Y').' to '.$record->ends_on->format('d M Y'))
                ->searchable()
                ->sortable(),
            TextColumn::make('year')
                ->label('Year')
                ->sortable()
                ->toggleable()
                ->visibleFrom('md'),
            TextColumn::make('kind')
                ->label('Type')
                ->badge()
                ->tooltip(fn (Edition $record): string => $record->isRehearsal()
                    ? 'Training data. Never reaches the public page.'
                    : 'A real edition. Results can be published.'),
            TextColumn::make('status')
                ->label('Status')
                ->badge(),
            TextColumn::make('overall_scoring_method')
                ->label('Overall scoring')
                ->badge()
                ->tooltip('Set on the Overall scoring page')
                ->toggleable()
                ->visibleFrom('md'),
            TextColumn::make('starts_on')
                ->label('Starts on')
                ->date('d M Y', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('ends_on')
                ->label('Ends on')
                ->date('d M Y', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('release_delay_minutes')
                ->label('Release delay')
                ->numeric()
                ->suffix(' min')
                ->tooltip('Minutes a verified result waits before it is published')
                ->toggleable()
                ->visibleFrom('md'),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    public static function getFilters(): array
    {
        return [
            SelectFilter::make('kind')
                ->label('Type')
                ->options(EditionKind::class),
            SelectFilter::make('status')
                ->label('Status')
                ->options(EditionStatus::class),
        ];
    }
}
