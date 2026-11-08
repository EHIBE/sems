<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Teams\Pages;

use App\Features\Directory\Actions\SaveTeamAction;
use App\Features\Directory\DTOs\SaveTeamData;
use App\Features\Directory\Models\Team;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Organizer\Resources\Teams\TeamResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Team>
 */
final class EditTeam extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = TeamResource::class;

    private SaveTeamAction $saveTeam;

    public function boot(SaveTeamAction $saveTeam): void
    {
        $this->saveTeam = $saveTeam;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            TeamResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $this->saveTeam->execute(
                PanelActor::current(),
                SaveTeamData::fromForm($data, $this->getRecord()->id),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
