<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Pages;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Models\Event;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Organizer\Resources\Events\EventResource;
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
            EventActionFeedback::halt(EventValidationException::field('edition_id', 'Select an edition before creating an event.'));
        }

        try {
            $saved = $this->saveEvent->execute(PanelActor::current(), SaveEventData::fromForm($data, null, $edition->id));
        } catch (ProblemException $problemException) {
            EventActionFeedback::halt($problemException);
        }

        return Event::query()->findOrFail($saved->id);
    }
}
