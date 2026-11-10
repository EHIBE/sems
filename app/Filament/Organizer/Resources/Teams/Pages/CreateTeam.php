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
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Team>
 */
final class CreateTeam extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = TeamResource::class;

    private SaveTeamAction $saveTeam;

    public function boot(SaveTeamAction $saveTeam): void
    {
        $this->saveTeam = $saveTeam;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Team
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveTeam->execute(PanelActor::current(), SaveTeamData::fromForm($data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Team::query()->findOrFail($saved->id);
    }
}
