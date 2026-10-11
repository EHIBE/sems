<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages;

use App\Features\Directory\Actions\SaveVenueAction;
use App\Features\Directory\DTOs\SaveVenueData;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource;
use App\Features\Directory\Filament\Ssg\Support\HaltsOnProblem;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Models\Venue;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Venue>
 */
final class EditVenue extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = VenueResource::class;

    private SaveVenueAction $saveVenue;

    public function boot(SaveVenueAction $saveVenue): void
    {
        $this->saveVenue = $saveVenue;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            VenueResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $this->saveVenue->execute(
                PanelActor::current(),
                SaveVenueData::fromForm($data, $this->getRecord()->id),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
