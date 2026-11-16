<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Tables;

use App\Features\Directory\Models\Venue;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;

trait VenueTableTrait
{
    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('name')
                ->label('Name')
                ->icon(Heroicon::OutlinedMapPin)
                ->description(fn (Venue $record): ?string => $record->notes === null || $record->notes === '' ? null : Str::limit($record->notes, 60))
                ->searchable()
                ->sortable(),
            TextColumn::make('notes')
                ->label('Notes')
                ->limit(80)
                ->tooltip(fn (Venue $record): ?string => $record->notes)
                ->placeholder('None')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->label('Updated')
                ->dateTime('d M Y, h:i A', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }
}
