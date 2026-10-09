<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class EventHasResultsException extends ProblemException
{
    public static function forEvent(int $eventId): self
    {
        return new self('This event has results and cannot be deleted.', ['event_id' => $eventId]);
    }

    public static function forEntries(int $eventId): self
    {
        return new self('This event has results, so its entries cannot be removed.', ['event_id' => $eventId]);
    }

    public static function forSession(int $eventId): self
    {
        return new self('This event has results, so its sessions cannot be deleted.', ['event_id' => $eventId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
