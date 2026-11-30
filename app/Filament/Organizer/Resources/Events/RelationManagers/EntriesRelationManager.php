<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\RelationManagers;

use App\Features\Directory\Contracts\TeamList;
use App\Features\Events\Actions\SaveEntriesAction;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\Models\Event;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class EntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'entries';

    protected static ?string $title = 'Entries';

    public function table(Table $table): Table
    {
        $teams = $this->teamOptions(resolve(TeamList::class));

        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('team_id')
                    ->label('Team')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->formatStateUsing(fn (int $state): string => $teams[$state] ?? '')
                    ->sortable(),
                TextColumn::make('label')
                    ->label('Label')
                    ->placeholder('None')
                    ->toggleable(),
            ])
            ->defaultSort('team_id')
            ->emptyStateHeading('No entries yet')
            ->emptyStateDescription('Use Edit entries to choose which teams take part in this event.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->description(fn (): ?string => $this->isSegmentOwner() ? 'Entries follow the pageant. Change them on the pageant.' : null)
            ->headerActions([
                Action::make('editEntries')
                    ->label('Edit entries')
                    ->hidden(fn (): bool => $this->isSegmentOwner())
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading('Entries')
                    ->modalDescription('One entry per team by default. Remove a team that does not take part, or add several labelled entries for one team.')
                    ->fillForm(fn (): array => ['entries' => $this->currentRows()])
                    ->schema([
                        Repeater::make('entries')
                            ->label('Entries')
                            ->columns(2)
                            ->addActionLabel('Add entry')
                            ->schema([
                                Select::make('team_id')
                                    ->label('Team')
                                    ->options($teams)
                                    ->required()
                                    ->native(false)
                                    ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                                    ->placeholder('Choose a team'),
                                TextInput::make('label')
                                    ->label('Label')
                                    ->trim()
                                    ->maxLength(255)
                                    ->placeholder('For example, Women')
                                    ->helperText('Optional. Tells apart several entries of one team.'),
                            ]),
                    ])
                    ->action(function (array $data, SaveEntriesAction $saveEntries): void {
                        $rows = $data['entries'] ?? [];

                        try {
                            $saveEntries->execute(
                                PanelActor::current(),
                                SaveEntriesData::fromForm($this->ownerEventId(), is_array($rows) ? $rows : []),
                            );
                        } catch (ProblemException $problemException) {
                            EventActionFeedback::halt($problemException);
                        }

                        Notification::make()->success()->title('Entries saved')->send();
                    }),
            ]);
    }

    /**
     * @return array<int, array{team_id: int, label: string|null}>
     */
    private function currentRows(): array
    {
        $rows = [];

        $entries = Event::query()
            ->findOrFail($this->ownerEventId())
            ->entries()
            ->orderBy('team_id')
            ->orderBy('label')
            ->get(['id', 'event_id', 'team_id', 'label']);

        foreach ($entries as $entry) {
            $rows[] = ['team_id' => $entry->team_id, 'label' => $entry->label];
        }

        return $rows;
    }

    private function isSegmentOwner(): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Event && $owner->isSegment();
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
    private function teamOptions(TeamList $teams): array
    {
        $options = [];

        foreach ($teams->all() as $team) {
            $options[$team->id] = $team->code.' - '.$team->name;
        }

        return $options;
    }
}
