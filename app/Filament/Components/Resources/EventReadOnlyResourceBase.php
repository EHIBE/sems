<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Models\Event;
use App\Filament\Components\Infolists\EventDetailInfolist;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Event>
 */
abstract class EventReadOnlyResourceBase extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $slug = 'events';

    protected static ?string $modelLabel = 'event';

    protected static ?string $navigationLabel = 'Events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return EventDetailInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        $categories = [];

        foreach (resolve(CategoryList::class)->all() as $category) {
            $categories[$category->id] = $category->name;
        }

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (Event $record): string => $categories[$record->category_id] ?? '')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category_id')
                    ->label('Category')
                    ->badge()
                    ->color('gray')
                    ->icon(Heroicon::OutlinedTag)
                    ->formatStateUsing(fn (int $state): string => $categories[$state] ?? '')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scoring_format')
                    ->label('Format')
                    ->badge(),
                IconColumn::make('is_scored')
                    ->label('Scored')
                    ->boolean()
                    ->tooltip(fn (Event $record): string => $record->is_scored ? 'Adds points to the standings' : 'Does not add points')
                    ->toggleable(),
                IconColumn::make('is_judged')
                    ->label('Judged')
                    ->boolean()
                    ->tooltip(fn (Event $record): string => $record->is_judged ? 'Scored by judges' : 'Result entered by a volunteer')
                    ->toggleable(),
                IconColumn::make('locked')
                    ->label('Result approved')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)
                    ->falseIcon(Heroicon::OutlinedLockOpen)
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn (Event $record): string => $record->hasApprovedResult() ? 'A result is approved' : 'No approved result yet')
                    ->state(fn (Event $record): bool => $record->hasApprovedResult()),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options($categories),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Events of the current edition appear here once the SSG has created them.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
