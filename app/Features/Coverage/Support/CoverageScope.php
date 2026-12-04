<?php

declare(strict_types=1);

namespace App\Features\Coverage\Support;

use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;

final readonly class CoverageScope
{
    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $events,
        private RoundCatalog $rounds,
    ) {}

    public function edition(): EditionData
    {
        return $this->editions->resolve() ?? throw CoverageValidationException::field('edition', 'There is no current edition.');
    }

    /**
     * @param  list<int>  $roundIds
     */
    public function assertRoundsInCurrentEdition(array $roundIds): void
    {
        $eventIds = array_values(array_map(static fn (EventData $event): int => $event->id, $this->events->forCurrentEdition()));
        $found = $this->rounds->findMany($roundIds);

        foreach ($roundIds as $roundId) {
            $round = $found[$roundId] ?? null;

            if (! $round instanceof RoundData || ! in_array($round->eventId, $eventIds, true)) {
                throw CoverageValidationException::field('rounds', 'A selected round is not in the current edition.');
            }
        }
    }
}
