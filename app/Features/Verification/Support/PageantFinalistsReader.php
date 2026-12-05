<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Verification\Actions\Engines\ComputePageantFinalists;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\DTOs\PageantSegmentStateData;

final readonly class PageantFinalistsReader implements PageantFinalists
{
    public function __construct(
        private EventCatalog $events,
        private PageantScores $scores,
        private ComputePageantFinalists $finalists,
    ) {}

    public function entryIdsOf(int $segmentId): ?array
    {
        $segment = $this->events->find($segmentId);

        if (! $segment instanceof EventData || $segment->parentEventId === null) {
            return null;
        }

        $pageant = $this->events->find($segment->parentEventId);

        if (! $pageant instanceof EventData) {
            return null;
        }

        $earlier = array_values(array_filter(
            $this->scores->official($pageant)->segments,
            static fn (PageantSegmentStateData $state): bool => $state->segment->id < $segment->id,
        ));

        if (! array_any($earlier, static fn (PageantSegmentStateData $state): bool => $state->segment->cutSize !== null)) {
            return null;
        }

        usort($earlier, static fn (PageantSegmentStateData $left, PageantSegmentStateData $right): int => $left->segment->id <=> $right->segment->id);
        $scores = [];

        foreach ($earlier as $state) {
            if (! $state->scores instanceof PageantSegmentScoresData) {
                return null;
            }

            $scores[] = $state->scores;
        }

        $pageantEntries = array_values($this->events->entries($pageant->id));
        $survivors = $this->finalists->execute(array_map(static fn (EntryData $entry): int => $entry->id, $pageantEntries), $scores)['survivors'];
        $keys = [];

        foreach ($pageantEntries as $entry) {
            if (in_array($entry->id, $survivors, true)) {
                $keys[$this->key($entry)] = true;
            }
        }

        return array_values(array_map(
            static fn (EntryData $entry): int => $entry->id,
            array_filter($this->events->entries($segment->id), fn (EntryData $entry): bool => isset($keys[$this->key($entry)])),
        ));
    }

    private function key(EntryData $entry): string
    {
        return $entry->teamId.'|'.mb_strtolower($entry->label ?? '');
    }
}
