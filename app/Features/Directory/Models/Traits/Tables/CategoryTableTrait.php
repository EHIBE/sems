<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Tables;

use App\Features\Directory\Models\Category;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;

trait CategoryTableTrait
{
    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Category $record): string => $record->slug)
                ->searchable(),
            TextColumn::make('slug')
                ->label('Slug')
                ->searchable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('color_token')
                ->label('Colour token')
                ->icon(Heroicon::OutlinedSwatch)
                ->toggleable(),
            TextColumn::make('sort')
                ->label('Sort order')
                ->tooltip('Lower numbers come first'),
        ];
    }
}
