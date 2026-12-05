<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Events\DTOs\EntryData;
use App\Features\Judging\DTOs\RoundEntryData;
use App\Features\Scoring\DTOs\RoundData;

final readonly class RoundEntries
{
    public function __construct(private EventCatalog $events, private PageantFinalists $finalists) {}

    /**
     * @return list<RoundEntryData> Every entry of the event, or only the finalists once a pageant cut applies to the segment, in the performance order of the round, the entries the order does not name last by id. A tiebreaker round has only the entries it names
     */
    public function of(RoundData $round): array
    {
        $entries = [];

        $finalists = $round->isTiebreaker ? null : $this->finalists->entryIdsOf($round->eventId);

        foreach ($this->events->entries($round->eventId) as $entry) {
            if ($finalists === null || in_array($entry->id, $finalists, true)) {
                $entries[$entry->id] = $entry;
            }
        }

        ksort($entries);

        $ordered = [];

        foreach ($round->entryOrder as $entryId) {
            if (isset($entries[$entryId])) {
                $ordered[$entryId] = $entries[$entryId];
            }
        }

        if (! $round->isTiebreaker) {
            $ordered += $entries;
        }

        return $this->numbered($ordered);
    }

    /**
     * @return list<int>
     */
    public function idsOf(RoundData $round): array
    {
        return array_map(static fn (RoundEntryData $entry): int => $entry->id, $this->of($round));
    }

    /**
     * @param  array<int, EntryData>  $ordered
     * @return list<RoundEntryData>
     */
    private function numbered(array $ordered): array
    {
        $numbered = [];
        $position = 0;

        foreach ($ordered as $entry) {
            $position++;
            $numbered[] = new RoundEntryData($entry->id, $entry->teamCode, $entry->teamName, $position);
        }

        return $numbered;
    }
}
