<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Exceptions\InvalidRoundException;

final readonly class CurrentEditionGuard
{
    public function __construct(private EventCatalog $events) {}

    public function currentEvent(int $eventId): EventData
    {
        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->id === $eventId) {
                return $event;
            }
        }

        throw InvalidRoundException::eventNotInCurrentEdition($eventId);
    }
}
