<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\RelationManagers;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Events\Actions\AssignVolunteersAction;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class VolunteerAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'volunteerAssignments';

    protected static ?string $title = 'Volunteers';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $names = $this->assignedNames(resolve(VolunteerList::class));
        $rounds = $this->roundOptions(resolve(RoundSchedule::class));

        return $table
            ->recordTitleAttribute('user_id')
            ->columns([
                TextColumn::make('user_id')
                    ->label('Volunteer')
                    ->formatStateUsing(fn (int $state): string => $names[$state] ?? 'Unknown volunteer'),
                TextColumn::make('round_id')
                    ->label('Covers')
                    ->icon(Heroicon::OutlinedQueueList)
                    ->formatStateUsing(fn (int $state): string => $rounds[$state] ?? 'Unknown round')
                    ->placeholder('Whole event'),
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedStar)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->tooltip(fn (VolunteerAssignment $record): string => $record->is_primary ? 'Primary volunteer of this scope' : 'Supporting volunteer'),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('round_id')->orderByDesc('is_primary'))
            ->emptyStateHeading('No volunteers assigned')
            ->emptyStateDescription('Use Assign volunteers to choose who enters the results of this event.')
            ->emptyStateIcon(Heroicon::OutlinedUserPlus)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->headerActions([
                Action::make('assignVolunteers')
                    ->label('Assign volunteers')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->modalHeading('Volunteers')
                    ->modalDescription('Give each volunteer the rounds they cover. A volunteer with no round covers the whole event and its final ranking. Mark at most one primary volunteer per round and one for the whole event.')
                    ->fillForm(fn (): array => ['volunteers' => $this->currentRows()])
                    ->schema([
                        Repeater::make('volunteers')
                            ->label('Volunteers')
                            ->columns(3)
                            ->addActionLabel('Add volunteer')
                            ->schema([
                                Select::make('user_id')
                                    ->label('Volunteer')
                                    ->options(fn (VolunteerList $volunteers): array => $this->volunteerOptions($volunteers))
                                    ->required()
                                    ->searchable()
                                    ->native(false)
                                    ->prefixIcon(Heroicon::OutlinedUser)
                                    ->placeholder('Choose a volunteer'),
                                Select::make('round_ids')
                                    ->label('Rounds')
                                    ->multiple()
                                    ->options($rounds)
                                    ->native(false)
                                    ->prefixIcon(Heroicon::OutlinedQueueList)
                                    ->placeholder('Whole event')
                                    ->helperText('Leave empty for the whole event.'),
                                Toggle::make('is_primary')
                                    ->label('Primary')
                                    ->default(false)
                                    ->inline(false)
                                    ->helperText('At most one per round and one for the whole event.'),
                            ]),
                    ])
                    ->action(function (array $data, AssignVolunteersAction $assignVolunteers): void {
                        $rows = $data['volunteers'] ?? [];

                        try {
                            $assignVolunteers->execute(
                                PanelActor::current(),
                                AssignVolunteersData::fromForm($this->ownerEventId(), is_array($rows) ? $rows : []),
                            );
                        } catch (ProblemException $problemException) {
                            EventActionFeedback::halt($problemException);
                        }

                        Notification::make()->success()->title('Volunteers saved')->send();
                    }),
            ]);
    }

    /**
     * @return list<array{user_id: int, round_ids: list<int>, is_primary: bool}> One row per volunteer and primary flag, the whole event apart from the rounds
     */
    private function currentRows(): array
    {
        $rows = [];

        $assignments = VolunteerAssignment::query()
            ->where('event_id', $this->ownerEventId())
            ->orderByDesc('is_primary')
            ->orderBy('user_id')
            ->orderBy('round_id')
            ->get(['id', 'event_id', 'round_id', 'user_id', 'is_primary']);

        foreach ($assignments as $assignment) {
            $key = $assignment->user_id.':'.($assignment->is_primary ? 1 : 0).':'.($assignment->round_id === null ? 'event' : 'rounds');
            $rows[$key] ??= ['user_id' => $assignment->user_id, 'round_ids' => [], 'is_primary' => $assignment->is_primary];

            if ($assignment->round_id !== null) {
                $rows[$key]['round_ids'][] = $assignment->round_id;
            }
        }

        return array_values($rows);
    }

    /**
     * @return array<int, string> The rounds of the event with their day and start, keyed by id
     */
    private function roundOptions(RoundSchedule $schedule): array
    {
        $options = [];
        $eventId = $this->ownerEventId();

        foreach ($schedule->forEvents([$eventId])[$eventId] ?? [] as $round) {
            $when = $round->startsAt?->setTimezone(DisplayTimezone::name())->format('M j, g:i A');
            $day = $round->dayNumber === null ? null : 'Day '.rtrim(rtrim($round->dayNumber, '0'), '.');
            $details = array_filter([$day, $when]);
            $options[$round->id] = $round->name.($details === [] ? '' : ' ('.implode(', ', $details).')');
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function assignedNames(VolunteerList $volunteers): array
    {
        $ids = [];

        foreach ($this->currentRows() as $row) {
            $ids[] = $row['user_id'];
        }

        $names = [];

        foreach ($volunteers->byIds($ids) as $volunteer) {
            $names[$volunteer->id] = $volunteer->name.' ('.$volunteer->username.')';
        }

        return $names;
    }

    /**
     * @return array<int, string>
     */
    private function volunteerOptions(VolunteerList $volunteers): array
    {
        $options = [];

        foreach ($volunteers->active() as $volunteer) {
            $options[$volunteer->id] = $volunteer->name.' ('.$volunteer->username.')';
        }

        return $options;
    }

    private function ownerEventId(): int
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Event) {
            abort(404);
        }

        return $owner->id;
    }
}
