<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers;

use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Events\Actions\SaveEntriesAction;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\Filament\Support\ActionFeedback;
use App\Features\Events\Filament\Support\PanelActor;
use App\Features\Events\Models\Event;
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
        $departments = $this->departmentOptions(resolve(DepartmentList::class));

        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('department_id')
                    ->label('Department')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->formatStateUsing(fn (int $state): string => $departments[$state] ?? '')
                    ->sortable(),
                TextColumn::make('label')
                    ->label('Label')
                    ->placeholder('None')
                    ->toggleable(),
            ])
            ->defaultSort('department_id')
            ->emptyStateHeading('No entries yet')
            ->emptyStateDescription('Use Edit entries to choose which departments take part in this event.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->headerActions([
                Action::make('editEntries')
                    ->label('Edit entries')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading('Entries')
                    ->modalDescription('One entry per department by default. Remove a department that does not take part, or add several labelled entries for one department.')
                    ->fillForm(fn (): array => ['entries' => $this->currentRows()])
                    ->schema([
                        Repeater::make('entries')
                            ->label('Entries')
                            ->columns(2)
                            ->addActionLabel('Add entry')
                            ->schema([
                                Select::make('department_id')
                                    ->label('Department')
                                    ->options($departments)
                                    ->required()
                                    ->native(false)
                                    ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                                    ->placeholder('Choose a department'),
                                TextInput::make('label')
                                    ->label('Label')
                                    ->trim()
                                    ->maxLength(255)
                                    ->placeholder('For example, Women')
                                    ->helperText('Optional. Tells apart several entries of one department.'),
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
                            ActionFeedback::halt($problemException);
                        }

                        Notification::make()->success()->title('Entries saved')->send();
                    }),
            ]);
    }

    /**
     * @return array<int, array{department_id: int, label: string|null}>
     */
    private function currentRows(): array
    {
        $rows = [];

        $entries = Event::query()
            ->findOrFail($this->ownerEventId())
            ->entries()
            ->orderBy('department_id')
            ->orderBy('label')
            ->get(['id', 'event_id', 'department_id', 'label']);

        foreach ($entries as $entry) {
            $rows[] = ['department_id' => $entry->department_id, 'label' => $entry->label];
        }

        return $rows;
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
    private function departmentOptions(DepartmentList $departments): array
    {
        $options = [];

        foreach ($departments->all() as $department) {
            $options[$department->id] = $department->code.' - '.$department->name;
        }

        return $options;
    }
}
