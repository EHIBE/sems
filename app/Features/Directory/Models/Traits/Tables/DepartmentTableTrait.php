<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Tables;

use App\Features\Directory\Models\Department;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;

trait DepartmentTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        return [
            ColorColumn::make('color_fill')
                ->label('Colour')
                ->tooltip(fn (Department $record): string => $record->color_fill),
            TextColumn::make('code')
                ->label('Code')
                ->badge()
                ->color('gray')
                ->searchable()
                ->sortable(),
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Department $record): string => 'Team: '.$record->team_name)
                ->searchable()
                ->sortable(),
            TextColumn::make('team_name')
                ->label('Team')
                ->searchable()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            ColorColumn::make('color_text')
                ->label('Text colour')
                ->tooltip(fn (Department $record): string => $record->color_text)
                ->toggleable(),
            ColorColumn::make('color_outline')
                ->label('Outline')
                ->placeholder('None')
                ->tooltip(fn (Department $record): ?string => $record->color_outline)
                ->toggleable(),
            TextColumn::make('updated_at')
                ->label('Updated')
                ->dateTime('d M Y, h:i A', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }
}
