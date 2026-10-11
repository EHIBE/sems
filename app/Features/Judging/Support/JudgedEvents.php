<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;

final readonly class JudgedEvents
{
    public function __construct(private EventCatalog $events) {}

    public function require(int $eventId): EventData
    {
        $event = $this->events->find($eventId);

        if (! $event instanceof EventData) {
            throw NotFoundException::for('event');
        }

        if (! $event->isJudged) {
            throw InvalidJudgingActionException::notAJudgedEvent();
        }

        return $event;
    }
}
