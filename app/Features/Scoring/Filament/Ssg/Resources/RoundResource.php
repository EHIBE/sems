<?php

declare(strict_types=1);

namespace App\Features\Scoring\Filament\Ssg\Resources;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Scoring\Actions\DeleteRoundAction;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages\CreateRound;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages\EditRound;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages\ListRounds;
use App\Features\Scoring\Filament\Ssg\Support\CurrentEditionEvents;
use App\Features\Scoring\Filament\Ssg\Support\PanelActor;
use App\Features\Scoring\Filament\Ssg\Support\ProblemNotification;
use App\Features\Scoring\Models\Round;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * @extends resource<Round>
 */
final class RoundResource extends Resource
{
    protected static ?string $model = Round::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Events';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Round>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('event_id', app(CurrentEditionEvents::class)->ids());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')
                ->label('Event')
                ->required()
                ->searchable()
                ->native(false)
                ->live()
                ->disabledOn('edit')
                ->getSearchResultsUsing(fn (string $search, EventCatalog $events): array => $events->search($search))
                ->getOptionLabelUsing(fn (mixed $value, EventCatalog $events): ?string => self::eventName($value, $events))
                ->afterStateUpdated(function (Set $set): void {
                    $set('entry_order', []);
                }),
            TextInput::make('name')
                ->label('Round name')
                ->required()
                ->trim()
                ->maxLength(255),
            TextInput::make('sequence')
                ->label('Sequence')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(65535),
            Select::make('kind')
                ->label('Kind')
                ->required()
                ->native(false)
                ->options(self::kindOptions())
                ->disabled(fn (?Round $record, EventResultGuard $results): bool => self::eventHasResults($record, $results))
                ->dehydrated()
                ->helperText(fn (?Round $record, EventResultGuard $results): ?string => self::eventHasResults($record, $results) ? 'Locked: the event of this round already has results.' : null),
            Select::make('entry_order')
                ->label('Performance order')
                ->multiple()
                ->reorderable()
                ->native(false)
                ->options(fn (Get $get, EventCatalog $events): array => self::entryOptions($get('event_id'), $events)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event_id')
                    ->label('Event')
                    ->formatStateUsing(fn (mixed $state, CurrentEditionEvents $names): string => is_int($state) ? $names->name($state) : ''),
                TextColumn::make('sequence')
                    ->label('Sequence')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Round')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kind')
                    ->label('Kind')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof RoundKind ? Str::headline($state->value) : ''),
                TextColumn::make('entries')
                    ->label('Entries')
                    ->state(fn (Round $record): int => count($record->entryOrder())),
            ])
            ->filters([
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->searchable()
                    ->native(false)
                    ->getSearchResultsUsing(fn (string $search, EventCatalog $events): array => $events->search($search))
                    ->getOptionLabelUsing(fn (mixed $value, EventCatalog $events): ?string => self::eventName($value, $events))
                    ->indicateUsing(self::eventIndicator(...)),
            ])
            ->defaultSort(self::orderByEventThenSequence(...))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make(),
                self::makeDeleteAction(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListRounds::route('/'),
            'create' => CreateRound::route('/create'),
            'edit' => EditRound::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Round $record, DeleteRoundAction $deleteRound): bool {
                try {
                    $deleteRound->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }

    /**
     * @return array<string, string>
     */
    private static function kindOptions(): array
    {
        $options = [];

        foreach (RoundKind::cases() as $kind) {
            $options[$kind->value] = Str::headline($kind->value);
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private static function entryOptions(mixed $eventId, EventCatalog $events): array
    {
        if (! is_numeric($eventId)) {
            return [];
        }

        $options = [];

        foreach ($events->entries((int) $eventId) as $entry) {
            $options[$entry->id] = $entry->departmentCode.' - '.$entry->teamName.($entry->label === null ? '' : ' ('.$entry->label.')');
        }

        return $options;
    }

    private static function eventHasResults(?Round $record, EventResultGuard $results): bool
    {
        return $record instanceof Round && $results->hasResults($record->event_id);
    }

    private static function eventName(mixed $value, EventCatalog $events): ?string
    {
        return is_numeric($value) ? $events->find((int) $value)?->name : null;
    }

    /**
     * @param  Builder<Round>  $query
     * @return Builder<Round>
     */
    private static function orderByEventThenSequence(Builder $query): Builder
    {
        return $query->orderBy('event_id')->orderBy('sequence');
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
