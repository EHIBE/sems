<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Venues\Pages;

use App\Features\Directory\Actions\SaveVenueAction;
use App\Features\Directory\DTOs\SaveVenueData;
use App\Features\Directory\Models\Venue;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Organizer\Resources\Venues\VenueResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Venue>
 */
final class CreateVenue extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = VenueResource::class;

    private SaveVenueAction $saveVenue;

    public function boot(SaveVenueAction $saveVenue): void
    {
        $this->saveVenue = $saveVenue;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Venue
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveVenue->execute(PanelActor::current(), SaveVenueData::fromForm($data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Venue::query()->findOrFail($saved->id);
    }
}
