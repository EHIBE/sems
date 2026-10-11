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
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Round>
 */
final class RoundResource extends Resource
{
    protected static ?string $model = Round::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?int $navigationSort = 20;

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
            Section::make('Round')
                ->description('Which event the round belongs to and where it sits in the running order.')
                ->icon(Heroicon::OutlinedQueueList)
                ->columns(2)
                ->schema([
                    Select::make('event_id')
                        ->label('Event')
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->disabledOn('edit')
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->placeholder('Search for an event')
                        ->getSearchResultsUsing(fn (string $search, EventCatalog $events): array => $events->search($search))
                        ->getOptionLabelUsing(fn (mixed $value, EventCatalog $events): ?string => self::eventName($value, $events))
                        ->afterStateUpdated(function (Set $set): void {
                            $set('entry_order', []);
                        })
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label('Round name')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->placeholder('For example, Semi final')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('sequence')
                        ->label('Sequence')
                        ->required()
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->prefix('#')
                        ->placeholder('1')
                        ->helperText('Position of the round within the event.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Judging and order')
                ->description('Whether judges score the round and the order the entries perform in.')
                ->icon(Heroicon::OutlinedStar)
                ->columns(2)
                ->schema([
                    Select::make('kind')
                        ->label('Kind')
                        ->required()
                        ->native(false)
                        ->options(self::kindOptions())
                        ->disabled(fn (?Round $record, EventResultGuard $results): bool => self::eventHasResults($record, $results))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedStar)
                        ->helperText(fn (?Round $record, EventResultGuard $results): string => self::eventHasResults($record, $results) ? 'Locked: the event of this round already has results.' : 'Judged rounds collect scores from judges. Informational rounds only record the order.')
                        ->columnSpanFull(),
                    Select::make('entry_order')
                        ->label('Performance order')
                        ->multiple()
                        ->reorderable()
                        ->native(false)
                        ->placeholder('Choose the entries in the order they perform')
                        ->helperText('Pick an event first. Drag to reorder.')
                        ->options(fn (Get $get, EventCatalog $events): array => self::entryOptions($get('event_id'), $events))
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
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
                    ->sortable(),
                TextColumn::make('kind')
                    ->label('Kind')
                    ->badge(),
                TextColumn::make('entries')
                    ->label('Entries')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->tooltip('Entries in the performance order')
                    ->state(fn (Round $record): int => count($record->entryOrder()))
                    ->toggleable(),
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
            ->emptyStateHeading('No rounds yet')
            ->emptyStateDescription('Rounds split an event into heats or stages, each with its own result. Add one to an event of the current edition.')
            ->emptyStateIcon(Heroicon::OutlinedQueueList)
            ->emptyStateActions([
                Action::make('createRound')
                    ->label('New round')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => self::getUrl('create'))
                    ->visible(fn (): bool => self::canCreate()),
            ])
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
            $options[$kind->value] = $kind->getLabel();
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
