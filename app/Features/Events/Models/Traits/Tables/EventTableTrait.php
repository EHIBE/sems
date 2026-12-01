<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Traits\Tables;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\Models\Event;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

trait EventTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        $categories = self::categoryOptions(resolve(CategoryList::class));

        return [
            ...self::identityColumns($categories),
            TextColumn::make('sessions_count')
                ->label('Sessions')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->sortable()
                ->toggleable()
                ->visibleFrom('md'),
            self::lockedColumn('Locked'),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    public static function getFilters(): array
    {
        return self::categoryFilters();
    }

    /**
     * @return array<int, Column>
     */
    public static function getReadOnlyTableSchema(): array
    {
        $categories = self::categoryOptions(resolve(CategoryList::class));

        return [
            ...self::identityColumns($categories),
            self::lockedColumn('Result approved'),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    public static function getReadOnlyFilters(): array
    {
        return self::categoryFilters();
    }

    /**
     * @param  array<int, string>  $categories
     * @return array<int, Column>
     */
    private static function identityColumns(array $categories): array
    {
        $pageants = self::pageantNames();

        return [
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Event $record): string => $record->parent_event_id === null
                    ? ($categories[$record->category_id] ?? '')
                    : 'Segment of '.($pageants[$record->parent_event_id] ?? 'a pageant'))
                ->searchable()
                ->sortable(),
            TextColumn::make('kind')
                ->label('Type')
                ->badge()
                ->icon(fn (?string $state): Heroicon => $state === 'Pageant' ? Heroicon::OutlinedRectangleStack : Heroicon::OutlinedPuzzlePiece)
                ->color(fn (?string $state): string => $state === 'Pageant' ? 'primary' : 'info')
                ->state(fn (Event $record): ?string => $record->is_pageant ? 'Pageant' : ($record->isSegment() ? 'Segment' : null))
                ->toggleable()
                ->visibleFrom('md'),
            TextColumn::make('segment_weight')
                ->label('Weight')
                ->suffix(' %')
                ->placeholder('-')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('category_id')
                ->label('Category')
                ->badge()
                ->color('gray')
                ->icon(Heroicon::OutlinedTag)
                ->formatStateUsing(fn (int $state): string => $categories[$state] ?? '')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('scoring_format')
                ->label('Scoring')
                ->badge(),
            TextColumn::make('competition_format')
                ->label('Competition')
                ->badge()
                ->toggleable(isToggledHiddenByDefault: true),
            IconColumn::make('is_scored')
                ->label('Scored')
                ->boolean()
                ->tooltip(fn (Event $record): string => $record->is_scored ? 'Adds points to the standings' : 'Does not add points')
                ->toggleable(isToggledHiddenByDefault: true),
            IconColumn::make('is_judged')
                ->label('Judged')
                ->boolean()
                ->tooltip(fn (Event $record): string => $record->is_judged ? 'Scored by judges' : 'Result entered by a volunteer')
                ->toggleable(isToggledHiddenByDefault: true),
            self::daysColumn(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function pageantNames(): array
    {
        $names = [];

        foreach (Event::query()->where('is_pageant', true)->get(['id', 'name']) as $pageant) {
            $names[$pageant->id] = $pageant->name;
        }

        return $names;
    }

    private static function daysColumn(): TextColumn
    {
        $eventIds = [];

        foreach (Event::query()->pluck('id') as $eventId) {
            if (is_int($eventId)) {
                $eventIds[] = $eventId;
            }
        }

        $spans = resolve(EventSpans::class)->forEvents($eventIds);
        $timezone = DisplayTimezone::name();

        return TextColumn::make('days')
            ->label('Days')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->state(fn (Event $record): ?string => ($spans[$record->id] ?? null)?->label($timezone))
            ->placeholder('Not scheduled')
            ->toggleable()
            ->visibleFrom('md');
    }

    private static function lockedColumn(string $label): IconColumn
    {
        return IconColumn::make('locked')
            ->label($label)
            ->boolean()
            ->trueIcon(Heroicon::OutlinedLockClosed)
            ->falseIcon(Heroicon::OutlinedLockOpen)
            ->trueColor('success')
            ->falseColor('gray')
            ->tooltip(fn (Event $record): string => $record->hasApprovedResult() ? 'A result is approved' : 'No approved result yet')
            ->state(fn (Event $record): bool => $record->hasApprovedResult());
    }

    /**
     * @return array<int, SelectFilter>
     */
    private static function categoryFilters(): array
    {
        return [
            SelectFilter::make('category_id')
                ->label('Category')
                ->options(self::categoryOptions(resolve(CategoryList::class))),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function categoryOptions(CategoryList $categories): array
    {
        $options = [];

        foreach ($categories->all() as $category) {
            $options[$category->id] = $category->name;
        }

        return $options;
    }
}
