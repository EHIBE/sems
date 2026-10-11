<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Scoring\Models\Round;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(11)]
final readonly class PurgeRoundPointersAction implements RehearsalPurger
{
    private const int CHUNK_SIZE = 500;

    public function __construct(private EventCatalog $events) {}

    public function execute(int $editionId): void
    {
        $eventIds = array_values($this->events->allIdsForEdition($editionId));

        foreach (array_chunk($eventIds, self::CHUNK_SIZE) as $chunk) {
            Round::query()
                ->whereIn('event_id', $chunk)
                ->whereNotNull('official_version_id')
                ->update(['official_version_id' => null]);
        }
    }
}
