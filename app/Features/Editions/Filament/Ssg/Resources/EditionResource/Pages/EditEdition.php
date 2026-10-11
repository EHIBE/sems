<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages;

use App\Features\Editions\Actions\SaveEditionAction;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Filament\Support\EditionFormData;
use App\Features\Editions\Filament\Support\HaltsOnProblem;
use App\Features\Editions\Filament\Support\PanelActor;
use App\Features\Editions\Models\Edition;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Edition>
 */
final class EditEdition extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = EditionResource::class;

    private SaveEditionAction $saveEdition;

    public function boot(SaveEditionAction $saveEdition): void
    {
        $this->saveEdition = $saveEdition;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $edition = $this->getRecord();

        try {
            $this->saveEdition->execute(
                PanelActor::current(),
                EditionFormData::edition($data, $edition->id, $edition->kind),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
