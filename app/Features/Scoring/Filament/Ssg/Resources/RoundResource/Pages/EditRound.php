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
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Round>
 */
final class EditRound extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = RoundResource::class;

    private SaveRoundAction $saveRound;

    public function boot(SaveRoundAction $saveRound): void
    {
        $this->saveRound = $saveRound;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            RoundResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $stored = $this->getRecord();

        try {
            $this->saveRound->execute(
                PanelActor::current(),
                SaveRoundData::fromForm([...$data, 'event_id' => $stored->event_id], $stored->id),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
