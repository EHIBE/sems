<?php

declare(strict_types=1);

namespace App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages;

use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource;
use App\Features\Scoring\Filament\Ssg\Support\HaltsOnProblem;
use App\Features\Scoring\Filament\Ssg\Support\PanelActor;
use App\Features\Scoring\Models\Round;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Round>
 */
final class CreateRound extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = RoundResource::class;

    private SaveRoundAction $saveRound;

    public function boot(SaveRoundAction $saveRound): void
    {
        $this->saveRound = $saveRound;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Round
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveRound->execute(PanelActor::current(), SaveRoundData::fromForm($data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Round::query()->findOrFail($saved->id);
    }
}
