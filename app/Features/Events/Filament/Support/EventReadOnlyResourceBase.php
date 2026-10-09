<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Support;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Models\Event;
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
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category_id')
                    ->label('Category')
                    ->formatStateUsing(fn (int $state): string => $categories[$state] ?? ''),
                TextColumn::make('scoring_format')
                    ->label('Format')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof ScoringFormat ? EventLabels::scoringFormat($state) : ''),
                IconColumn::make('is_scored')
                    ->label('Scored')
                    ->boolean(),
                IconColumn::make('is_judged')
                    ->label('Judged')
                    ->boolean(),
                IconColumn::make('locked')
                    ->label('Result approved')
                    ->boolean()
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
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
