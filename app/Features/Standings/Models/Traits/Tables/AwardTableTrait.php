<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Traits\Tables;

use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Support\PointsText;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;

trait AwardTableTrait
{
    /**
     * @param  array<int, string>  $eventNames  Event names keyed by event id
     * @return array<int, Column>
     */
    public static function getTableSchema(array $eventNames): array
    {
        return [
            TextColumn::make('event_id')
                ->label('Event')
                ->formatStateUsing(fn (int $state): string => $eventNames[$state] ?? 'Event '.$state)
                ->placeholder('Whole edition')
                ->sortable(),
            TextColumn::make('title')
                ->label('Title')
                ->weight(FontWeight::Bold)
                ->searchable()
                ->sortable(),
            TextColumn::make('points_tenths')
                ->label('Points')
                ->formatStateUsing(fn (int $state): string => PointsText::fromTenths($state))
                ->sortable(),
            TextColumn::make('status')
                ->label('Winner')
                ->state(fn (Award $record): string => self::winnerStatus($record))
                ->badge()
                ->color(fn (Award $record): string => match (true) {
                    $record->isArchived() => 'gray',
                    $record->activeWinner instanceof AwardWinner => 'success',
                    default => 'warning',
                })
                ->description(fn (Award $record): string => $record->activeWinner?->namesText() ?? ''),
        ];
    }

    private static function winnerStatus(Award $award): string
    {
        if ($award->isArchived()) {
            return 'Archived';
        }

        return $award->activeWinner instanceof AwardWinner ? 'Assigned' : 'No winner yet';
    }
}
