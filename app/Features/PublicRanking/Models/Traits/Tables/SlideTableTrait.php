<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Traits\Tables;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Models\Slide;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;

trait SlideTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        return [
            ImageColumn::make('preview')
                ->label('Preview')
                ->state(fn (Slide $record): ?string => $record->image_path === null || ! $record->is_active ? null : route(SlideData::IMAGE_ROUTE, ['file' => basename($record->image_path)]))
                ->imageHeight('3rem')
                ->placeholder(fn (Slide $record): string => $record->kind->isBuiltIn() ? 'Built-in' : 'Turned off'),
            TextColumn::make('kind')
                ->label('Slide')
                ->formatStateUsing(fn (Slide $record): string => $record->kind->label())
                ->description(fn (Slide $record): ?string => $record->image_alt),
            TextColumn::make('duration_seconds')
                ->label('Duration')
                ->state(fn (Slide $record): string => $record->durationSeconds().' s')
                ->description(fn (Slide $record): ?string => $record->duration_seconds === null ? 'Default' : null)
                ->visibleFrom('md'),
        ];
    }
}
