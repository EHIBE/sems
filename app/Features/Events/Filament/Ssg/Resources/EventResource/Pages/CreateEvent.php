<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Ssg\Resources\EventResource\Pages;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Filament\Ssg\Resources\EventResource;
use App\Features\Events\Filament\Support\ActionFeedback;
use App\Features\Events\Filament\Support\EditionScope;
use App\Features\Events\Filament\Support\PanelActor;
use App\Features\Events\Models\Event;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Event>
 */
final class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    private SaveEventAction $saveEvent;

    public function boot(SaveEventAction $saveEvent): void
    {
        $this->saveEvent = $saveEvent;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $edition = EditionScope::current();

        if (! $edition instanceof EditionData) {
            ActionFeedback::halt(EventValidationException::field('edition_id', 'Select an edition before creating an event.'));
        }

        try {
            $saved = $this->saveEvent->execute(PanelActor::current(), SaveEventData::fromForm($data, null, $edition->id));
        } catch (ProblemException $problemException) {
            ActionFeedback::halt($problemException);
        }

        return Event::query()->findOrFail($saved->id);
    }
}
