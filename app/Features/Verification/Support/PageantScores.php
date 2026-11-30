<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Actions\Engines\ComputePageantRanking;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantScoresData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\DTOs\PageantSegmentStateData;

final readonly class PageantScores
{
    public function __construct(
        private EventCatalog $events,
        private ResultVersions $versions,
        private ComputePageantRanking $ranking,
    ) {}

    public function official(EventData $pageant): PageantScoresData
    {
        return $this->load($pageant, false);
    }

    public function live(EventData $pageant): PageantScoresData
    {
        return $this->load($pageant, true);
    }

    private function load(EventData $pageant, bool $isLive): PageantScoresData
    {
        $segments = array_values(array_filter(
            $this->events->forEdition($pageant->editionId),
            static fn (EventData $event): bool => $event->parentEventId === $pageant->id,
        ));
        $entries = $this->events->entriesForEvents([$pageant->id, ...array_map(static fn (EventData $segment): int => $segment->id, $segments)]);
        $versions = $isLive ? $this->newest($segments) : $this->officialVersions($segments);
        $pageantEntries = array_values($entries[$pageant->id] ?? []);
        $states = [];

        foreach ($segments as $segment) {
            $version = $versions[$segment->id] ?? null;
            $states[] = new PageantSegmentStateData($segment, $version, $this->scores($segment, $version, array_values($entries[$segment->id] ?? []), $pageantEntries));
        }

        return new PageantScoresData($pageant, $states, $pageantEntries, $this->placements($states, $pageantEntries));
    }

    /**
     * @param  list<EventData>  $segments
     * @return array<int, ResultVersionData>
     */
    private function officialVersions(array $segments): array
    {
        $ids = array_values(array_filter(array_map(static fn (EventData $segment): ?int => $segment->officialVersionId, $segments), static fn (?int $id): bool => $id !== null));
        $byEvent = [];

        foreach ($ids === [] ? [] : $this->versions->findMany($ids) as $version) {
            $byEvent[$version->eventId] = $version;
        }

        return $byEvent;
    }

    /**
     * @param  list<EventData>  $segments
     * @return array<int, ResultVersionData>
     */
    private function newest(array $segments): array
    {
        $byEvent = [];
        $latest = $segments === [] ? [] : $this->versions->latestPerScopeForEvents(array_map(static fn (EventData $segment): int => $segment->id, $segments));

        foreach ($latest as $eventId => $scopes) {
            $final = $scopes[0] ?? null;

            if ($final instanceof ResultVersionData) {
                $byEvent[$eventId] = $final;
            }
        }

        return $byEvent;
    }

    /**
     * @param  list<EntryData>  $segmentEntries
     * @param  list<EntryData>  $pageantEntries
     */
    private function scores(EventData $segment, ?ResultVersionData $version, array $segmentEntries, array $pageantEntries): ?PageantSegmentScoresData
    {
        if (! $version instanceof ResultVersionData || $segment->segmentWeightHundredths === null) {
            return null;
        }

        $pageantByKey = [];

        foreach ($pageantEntries as $entry) {
            $pageantByKey[$this->key($entry)] = $entry->id;
        }

        $segmentKeys = [];

        foreach ($segmentEntries as $entry) {
            $segmentKeys[$entry->id] = $this->key($entry);
        }

        $scores = array_fill_keys(array_values($pageantByKey), 0);

        foreach ($version->entries as $line) {
            $pageantEntryId = $pageantByKey[$segmentKeys[$line->eventEntryId] ?? ''] ?? null;

            if ($pageantEntryId === null) {
                continue;
            }

            if ($line->status === EntryStatus::Competing && $line->rawScoreThousandths === null) {
                return null;
            }

            $scores[$pageantEntryId] = $line->status === EntryStatus::Competing ? $line->rawScoreThousandths ?? 0 : 0;
        }

        return new PageantSegmentScoresData($segment->id, $segment->segmentWeightHundredths, $scores);
    }

    /**
     * @param  list<PageantSegmentStateData>  $states
     * @param  list<EntryData>  $pageantEntries
     * @return list<PageantPlacementData>
     */
    private function placements(array $states, array $pageantEntries): array
    {
        $scores = array_values(array_filter(array_map(static fn (PageantSegmentStateData $state): ?PageantSegmentScoresData => $state->scores, $states)));

        if ($states === [] || $pageantEntries === [] || count($scores) !== count($states)) {
            return [];
        }

        $weights = array_sum(array_map(static fn (PageantSegmentScoresData $segment): int => $segment->weightHundredths, $scores));

        if ($weights !== ComputePageantRanking::WEIGHT_TOTAL_HUNDREDTHS) {
            return [];
        }

        return $this->ranking->execute(array_map(static fn (EntryData $entry): int => $entry->id, $pageantEntries), $scores);
    }

    private function key(EntryData $entry): string
    {
        return $entry->teamId.'|'.mb_strtolower($entry->label ?? '');
    }
}
