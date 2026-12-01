<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Traits\Tables;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Queries\RoundMatchups;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;

trait RoundTableTrait
{
    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('name')
                ->label('Round')
                ->description(fn (Round $record, CurrentEditionEvents $names): string => $names->name($record->event_id))
                ->searchable()
                ->sortable(),
            TextColumn::make('event_id')
                ->label('Event')
                ->icon(Heroicon::OutlinedTrophy)
                ->formatStateUsing(fn (mixed $state, CurrentEditionEvents $names): string => is_int($state) ? $names->name($state) : '')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('sequence')
                ->label('Sequence')
                ->prefix('#')
                ->sortable()
                ->visibleFrom('md'),
            TextColumn::make('matchup')
                ->label('Matchup')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->wrap()
                ->state(fn (Round $record, RoundMatchups $matchups, HasTable $livewire): string => $matchups->text($record, $livewire->getTableRecords())),
            TextColumn::make('starts_at')
                ->label('Starts')
                ->icon(Heroicon::OutlinedClock)
                ->dateTime('M j, g:i A', DisplayTimezone::name())
                ->placeholder('Not scheduled')
                ->sortable(),
            TextColumn::make('day_number')
                ->label('Day')
                ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? 'Day '.rtrim(rtrim((string) $state, '0'), '.') : '')
                ->placeholder('Not set')
                ->toggleable()
                ->visibleFrom('md'),
            TextColumn::make('entries')
                ->label('Entries')
                ->icon(Heroicon::OutlinedUserGroup)
                ->tooltip('Entries in the performance order')
                ->state(fn (Round $record): int => count($record->entryOrder()))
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
            SelectFilter::make('event_id')
                ->label('Event')
                ->searchable()
                ->native(false)
                ->getSearchResultsUsing(fn (string $search, EventCatalog $events): array => $events->search($search))
                ->getOptionLabelUsing(fn (mixed $value, EventCatalog $events): ?string => is_numeric($value) ? $events->find((int) $value)?->name : null)
                ->indicateUsing(self::eventIndicator(...)),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, string>
     */
    private static function eventIndicator(array $state, CurrentEditionEvents $names): array
    {
        $eventId = $state['value'] ?? null;

        return is_numeric($eventId) ? ['Event: '.$names->name((int) $eventId)] : [];
    }
}
