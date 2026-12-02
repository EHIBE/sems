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

    public static function forAddedEntries(int $eventId): self
    {
        return new self('This event has results, so entries cannot be added or restored.', ['event_id' => $eventId]);
    }

    public static function forJudgedFlag(int $eventId): self
    {
        return new self('This event has results, so it can no longer be switched between judged and not judged.', ['event_id' => $eventId]);
    }

    public static function forPageantFlag(int $eventId): self
    {
        return new self('This event has results, so it can no longer be turned into or out of a pageant.', ['event_id' => $eventId]);
    }

    public static function forCompetitionFormat(int $eventId): self
    {
        return new self('This event has results, so its competition format can no longer change.', ['event_id' => $eventId]);
    }

    public static function forMatchSettings(int $eventId): self
    {
        return new self('This event has results, so its Grand Final Reset and period settings can no longer change.', ['event_id' => $eventId]);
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
