<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\RelationManagers;

use App\Features\Events\Actions\CopyPointsTableAction;
use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\CopyPointsTableData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\PointsFormat;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

final class PointsTableRelationManager extends RelationManager
{
    protected static string $relationship = 'pointsTableRows';

    protected static ?string $title = 'Points table';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (! $ownerRecord instanceof Event || ! $ownerRecord->isSegment()) && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('rank')
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->icon(Heroicon::OutlinedTrophy)
                    ->formatStateUsing(function (int $state): string {
                        $ordinal = Number::ordinal($state);

                        return $ordinal === false ? (string) $state : $ordinal;
                    })
                    ->sortable(),
                TextColumn::make('points')
                    ->label('Points')
                    ->suffix(' points'),
            ])
            ->defaultSort('rank')
            ->emptyStateHeading('No points table yet')
            ->emptyStateDescription('Use Edit points table to set the points of each rank, or copy the table of another event.')
            ->emptyStateIcon(Heroicon::OutlinedTableCells)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->headerActions([
                $this->editPointsTableAction(),
                $this->copyPointsTableAction(),
            ]);
    }

    private function editPointsTableAction(): Action
    {
        return Action::make('editPointsTable')
            ->label('Edit points table')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading('Points table')
            ->modalDescription('Ranks must be contiguous from 1. Points cannot be negative and cannot increase as the rank gets worse.')
            ->fillForm(fn (): array => ['rows' => $this->currentRows()])
            ->schema([
                Repeater::make('rows')
                    ->label('Rank to points')
                    ->columns(2)
                    ->addActionLabel('Add rank')
                    ->schema([
                        TextInput::make('rank')
                            ->label('Rank')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required()
                            ->prefix('#')
                            ->placeholder('1'),
                        TextInput::make('points')
                            ->label('Points')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.1)
                            ->required()
                            ->suffix('points')
                            ->placeholder('10.0'),
                    ]),
            ])
            ->action(function (array $data, SavePointsTableAction $savePointsTable): void {
                $rows = $data['rows'] ?? [];

                try {
                    $savePointsTable->execute(
                        PanelActor::current(),
                        SavePointsTableData::fromForm($this->ownerEventId(), is_array($rows) ? $rows : []),
                    );
                } catch (ProblemException $problemException) {
                    EventActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Points table saved')->send();
            });
    }

    private function copyPointsTableAction(): Action
    {
        return Action::make('copyPointsTable')
            ->label('Copy from another event')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->modalHeading('Copy the points table')
            ->modalDescription('This replaces the points table of this event with the one of the chosen event.')
            ->schema([
                Select::make('source_event_id')
                    ->label('Copy from')
                    ->options(fn (EventCatalog $events): array => $this->sourceOptions($events))
                    ->required()
                    ->searchable()
                    ->native(false),
            ])
            ->action(function (array $data, CopyPointsTableAction $copyPointsTable): void {
                $source = $data['source_event_id'] ?? null;

                try {
                    $copyPointsTable->execute(
                        PanelActor::current(),
                        new CopyPointsTableData($this->ownerEventId(), is_numeric($source) ? (int) $source : 0),
                    );
                } catch (ProblemException $problemException) {
                    EventActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Points table copied')->send();
            });
    }

    /**
     * @return array<int, array{rank: int, points: string}>
     */
    private function currentRows(): array
    {
        $rows = [];

        $points = Event::query()
            ->findOrFail($this->ownerEventId())
            ->pointsTableRows()
            ->orderBy('rank')
            ->get(['id', 'event_id', 'rank', 'points']);

        foreach ($points as $row) {
            $rows[] = ['rank' => $row->rank, 'points' => PointsFormat::toDecimal($row->tenths())];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function sourceOptions(EventCatalog $events): array
    {
        $owner = Event::query()->findOrFail($this->ownerEventId());
        $options = [];

        foreach ($events->forEdition($owner->edition_id) as $event) {
            if ($event->id !== $owner->id) {
                $options[$event->id] = $event->name;
            }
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
