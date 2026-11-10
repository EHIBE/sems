<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Pages;

use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Models\Event;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Organizer\Resources\Events\EventResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Event>
 */
final class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    private SaveEventAction $saveEvent;

    public function boot(SaveEventAction $saveEvent): void
    {
        $this->saveEvent = $saveEvent;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            EventResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $this->saveEvent->execute(
                PanelActor::current(),
                SaveEventData::fromForm($data, $this->getRecord()->id),
            );
        } catch (ProblemException $problemException) {
            EventActionFeedback::halt($problemException);
        }

        return $record->refresh();
    }
}
