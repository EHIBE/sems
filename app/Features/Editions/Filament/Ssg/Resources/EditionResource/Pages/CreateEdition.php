<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages;

use App\Features\Editions\Actions\SaveEditionAction;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Filament\Support\EditionFormData;
use App\Features\Editions\Filament\Support\HaltsOnProblem;
use App\Features\Editions\Filament\Support\PanelActor;
use App\Features\Editions\Models\Edition;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Edition>
 */
final class CreateEdition extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = EditionResource::class;

    protected static bool $canCreateAnother = false;

    private SaveEditionAction $saveEdition;

    public function boot(SaveEditionAction $saveEdition): void
    {
        $this->saveEdition = $saveEdition;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Edition
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveEdition->execute(PanelActor::current(), EditionFormData::edition($data, null, EditionKind::Real));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Edition::query()->findOrFail($saved->id);
    }
}
