<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\RelationManagers;

use App\Features\Scoring\Actions\DeleteRoundAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\RelationManagers\RoundsRelationManagerBase;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class RoundsRelationManager extends RoundsRelationManagerBase
{
    use HaltsOnProblem;

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Round::getForm());
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->headerActions([
                CreateAction::make()
                    ->fillForm(fn (): array => ['event_id' => $this->ownerEventId()])
                    ->using(function (array $data, SaveRoundAction $saveRound): Model {
                        /** @var array<string, mixed> $data */
                        try {
                            $saved = $saveRound->execute(PanelActor::current(), SaveRoundData::fromForm([...$data, 'event_id' => $this->ownerEventId()]));
                        } catch (ProblemException $problemException) {
                            $this->haltWith($problemException);
                        }

                        return Round::query()->findOrFail($saved->id);
                    }),
            ])
            ->recordActions([
                RowActionGroup::make([
                    Round::getViewAction(),
                    EditAction::make()
                        ->using(function (Round $record, array $data, SaveRoundAction $saveRound): Model {
                            /** @var array<string, mixed> $data */
                            try {
                                $saveRound->execute(PanelActor::current(), SaveRoundData::fromForm([...$data, 'event_id' => $record->event_id], $record->id));
                            } catch (ProblemException $problemException) {
                                $this->haltWith($problemException);
                            }

                            return $record->refresh();
                        }),
                    DeleteAction::make()
                        ->using(function (Round $record, DeleteRoundAction $deleteRound): bool {
                            try {
                                $deleteRound->execute(PanelActor::current(), $record->id);
                            } catch (ProblemException $problemException) {
                                ProblemNotification::make($problemException)->send();

                                return false;
                            }

                            return true;
                        }),
                ]),
            ]);
    }
}
