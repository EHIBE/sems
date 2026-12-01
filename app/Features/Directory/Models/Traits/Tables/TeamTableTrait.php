<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Tables;

use App\Features\Directory\Models\Team;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;

trait TeamTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        return [
            ColorColumn::make('color_fill')
                ->label('Colour')
                ->tooltip(fn (Team $record): string => $record->color_fill),
            TextColumn::make('code')
                ->label('Code')
                ->badge()
                ->color('gray')
                ->searchable()
                ->sortable(),
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Team $record): string => 'Squad: '.$record->squad_name)
                ->searchable()
                ->sortable(),
            TextColumn::make('squad_name')
                ->label('Squad')
                ->searchable()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            ColorColumn::make('color_text')
                ->label('Text colour')
                ->tooltip(fn (Team $record): string => $record->color_text)
                ->toggleable()
                ->visibleFrom('md'),
            ColorColumn::make('color_outline')
                ->label('Outline')
                ->placeholder('None')
                ->tooltip(fn (Team $record): ?string => $record->color_outline)
                ->toggleable()
                ->visibleFrom('md'),
            TextColumn::make('updated_at')
                ->label('Updated')
                ->dateTime('d M Y, h:i A', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }
}
