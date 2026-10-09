<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventAvailability;
use App\Features\Events\Models\Event;
use Illuminate\Database\ConnectionInterface;

final readonly class EloquentEventAvailability implements EventAvailability
{
    public function __construct(private ConnectionInterface $database) {}

    public function acceptsResults(int $eventId): bool
    {
        return Event::query()
            ->whereKey($eventId)
            ->whereIn(
                'edition_id',
                $this->database->table('editions')
                    ->where('status', '<>', EditionStatus::Closed->value)
                    ->select('id'),
            )
            ->exists();
    }
}
