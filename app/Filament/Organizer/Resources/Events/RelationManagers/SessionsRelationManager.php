<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\RelationManagers;

use App\Features\Directory\Contracts\VenueList;
use App\Features\Events\Actions\DeleteSessionAction;
use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'Sessions';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (! $ownerRecord instanceof Event || ! $ownerRecord->is_pageant) && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Schedule')
                ->description('When the session starts and ends, in '.DisplayTimezone::name().' time.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema([
                    DateTimePicker::make('starts_at')
                        ->label('Starts')
                        ->required()
                        ->seconds(false)
                        ->timezone(DisplayTimezone::name())
                        ->prefixIcon(Heroicon::OutlinedCalendarDays)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    DateTimePicker::make('ends_at')
                        ->label('Ends')
                        ->seconds(false)
                        ->timezone(DisplayTimezone::name())
                        ->after('starts_at')
                        ->prefixIcon(Heroicon::OutlinedCalendarDays)
                        ->helperText('Optional. Must be after the start.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Details')
                ->description('Where the session takes place and how it is named.')
                ->icon(Heroicon::OutlinedMapPin)
                ->columns(2)
                ->schema([
                    Select::make('venue_id')
                        ->label('Venue')
                        ->options(fn (VenueList $venues): array => $this->venueOptions($venues))
                        ->searchable()
                        ->native(false)
                        ->prefixIcon(Heroicon::OutlinedMapPin)
                        ->placeholder('Not set')
                        ->columnSpanFull(),
                    TextInput::make('label')
                        ->label('Label')
                        ->trim()
                        ->maxLength(255)
                        ->placeholder('For example, Round 1')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('day_number')
                        ->label('Day number')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(99.9)
                        ->step(0.1)
                        ->prefix('Day')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Matchup')
                ->description('The teams that play in this session, shown on the public schedule. Leave empty when every entered team takes part.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    Select::make('entry_ids')
                        ->label('Teams')
                        ->multiple()
                        ->options(fn (EventCatalog $catalog): array => $this->entryOptions($catalog))
                        ->native(false)
                        ->placeholder('Every entered team'),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        $venues = $this->venueOptions(resolve(VenueList::class));

        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->description(fn (EventSession $record): ?string => $record->label)
                    ->dateTime('D j M Y, H:i', DisplayTimezone::name())
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Ends')
                    ->dateTime('H:i', DisplayTimezone::name())
                    ->placeholder('Not set')
                    ->visibleFrom('md'),
                TextColumn::make('venue_id')
                    ->label('Venue')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '' : ($venues[$state] ?? ''))
                    ->placeholder('Not set'),
                TextColumn::make('label')
                    ->label('Label')
                    ->placeholder('None')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('day_number')
                    ->label('Day')
                    ->toggleable()
                    ->visibleFrom('md'),
            ])
            ->defaultSort('starts_at')
            ->emptyStateHeading('No sessions scheduled')
            ->emptyStateDescription('Add the time and venue of each round or heat of this event.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, SaveSessionAction $saveSession): Model {
                        /** @var array<string, mixed> $data */
                        try {
                            $saved = $saveSession->execute(
                                PanelActor::current(),
                                SaveSessionData::fromForm($data, $this->ownerEventId()),
                            );
                        } catch (ProblemException $problemException) {
                            EventActionFeedback::halt($problemException);
                        }

                        return EventSession::query()->findOrFail($saved->id);
                    }),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make()
                        ->mutateRecordDataUsing(function (array $data, EventSession $record): array {
                            $data['entry_ids'] = $record->entries()->pluck('event_entries.id')->all();

                            return $data;
                        })
                        ->using(function (EventSession $record, array $data, SaveSessionAction $saveSession): Model {
                            /** @var array<string, mixed> $data */
                            try {
                                $saveSession->execute(
                                    PanelActor::current(),
                                    SaveSessionData::fromForm($data, $record->event_id, $record->id),
                                );
                            } catch (ProblemException $problemException) {
                                EventActionFeedback::halt($problemException);
                            }

                            return $record->refresh();
                        }),
                    DeleteAction::make()
                        ->using(function (EventSession $record, DeleteSessionAction $deleteSession): bool {
                            try {
                                $deleteSession->execute(PanelActor::current(), $record->id);
                            } catch (ProblemException $problemException) {
                                EventActionFeedback::halt($problemException);
                            }

                            return true;
                        }),
                ]),
            ]);
    }

    private function ownerEventId(): int
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Event) {
            abort(404);
        }

        return $owner->id;
    }

    /**
     * @return array<int, string>
     */
    private function entryOptions(EventCatalog $catalog): array
    {
        $options = [];

        foreach ($catalog->entries($this->ownerEventId()) as $entry) {
            $options[$entry->id] = $entry->label === null ? $entry->teamCode.' · '.$entry->squadName : $entry->teamCode.' · '.$entry->label;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function venueOptions(VenueList $venues): array
    {
        $options = [];

        foreach ($venues->all() as $venue) {
            $options[$venue->id] = $venue->name;
        }

        return $options;
    }
}
