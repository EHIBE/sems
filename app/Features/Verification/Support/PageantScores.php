<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Contracts\SegmentDeductions;
use App\Features\Standings\DTOs\SegmentDeductionData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Actions\Engines\ApplySegmentDeductions;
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
        private SegmentDeductions $deductions,
        private ApplySegmentDeductions $applyDeductions,
        private RoundCatalog $rounds,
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
        $deductions = $this->deductions->approvedFor(array_map(static fn (EventData $segment): int => $segment->id, $segments));
        $states = [];

        foreach ($segments as $segment) {
            $version = $versions[$segment->id] ?? null;
            $scores = $this->scores($segment, $version, array_values($entries[$segment->id] ?? []), $pageantEntries);
            $states[] = new PageantSegmentStateData($segment, $version, $scores instanceof PageantSegmentScoresData ? $this->deducted($scores, $deductions[$segment->id] ?? [], $pageantEntries) : null);
        }

        $tiebreakers = $this->tiebreakers($segments);

        return new PageantScoresData($pageant, $states, $pageantEntries, $this->placements($states, $pageantEntries, $this->tiebreakOrders($tiebreakers, $entries, $pageantEntries)), $tiebreakers);
    }

    /**
     * @param  list<EventData>  $segments
     * @return list<RoundData>
     */
    private function tiebreakers(array $segments): array
    {
        $rounds = [];

        foreach ($segments === [] ? [] : $this->rounds->forEvents(array_map(static fn (EventData $segment): int => $segment->id, $segments)) as $eventRounds) {
            foreach ($eventRounds as $round) {
                if ($round->isTiebreaker) {
                    $rounds[] = $round;
                }
            }
        }

        usort($rounds, static fn (RoundData $left, RoundData $right): int => $left->id <=> $right->id);

        return $rounds;
    }

    /**
     * @param  list<RoundData>  $tiebreakers
     * @param  array<int, array<int, EntryData>>  $entries
     * @param  list<EntryData>  $pageantEntries
     * @return list<array<int, int>> Each approved tiebreaker round as pageant entry id to its rank, a candidate who did not compete last
     */
    private function tiebreakOrders(array $tiebreakers, array $entries, array $pageantEntries): array
    {
        $approved = array_values(array_filter(array_map(static fn (RoundData $round): ?int => $round->officialVersionId, $tiebreakers), static fn (?int $id): bool => $id !== null));
        $versions = $approved === [] ? [] : $this->versions->findMany($approved);
        $pageantByKey = [];
        $orders = [];

        foreach ($pageantEntries as $entry) {
            $pageantByKey[$this->key($entry)] = $entry->id;
        }

        foreach ($tiebreakers as $round) {
            $version = $round->officialVersionId === null ? null : ($versions[$round->officialVersionId] ?? null);

            if (! $version instanceof ResultVersionData) {
                continue;
            }

            $segmentKeys = [];

            foreach ($entries[$round->eventId] ?? [] as $entry) {
                $segmentKeys[$entry->id] = $this->key($entry);
            }

            $ranks = [];

            foreach ($version->entries as $line) {
                $pageantEntryId = $pageantByKey[$segmentKeys[$line->eventEntryId] ?? ''] ?? null;

                if ($pageantEntryId !== null) {
                    $ranks[$pageantEntryId] = $line->status === EntryStatus::Competing && $line->rank !== null ? $line->rank : count($version->entries) + 1;
                }
            }

            $orders[] = $ranks;
        }

        return $orders;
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

        return new PageantSegmentScoresData($segment->id, $segment->segmentWeightHundredths, $scores, cutSize: $segment->cutSize);
    }

    /**
     * @param  array<int, list<SegmentDeductionData>>  $deductions  Team id to its approved deductions on this segment
     * @param  list<EntryData>  $pageantEntries
     */
    private function deducted(PageantSegmentScoresData $scores, array $deductions, array $pageantEntries): PageantSegmentScoresData
    {
        if ($deductions === []) {
            return $scores;
        }

        $final = $scores->scoresThousandths;
        $raw = [];

        foreach ($pageantEntries as $entry) {
            $teamDeductions = $deductions[$entry->teamId] ?? [];

            if ($teamDeductions === [] || ! isset($final[$entry->id])) {
                continue;
            }

            $raw[$entry->id] = $final[$entry->id];
            $final[$entry->id] = $this->applyDeductions->execute($final[$entry->id], $teamDeductions);
        }

        return new PageantSegmentScoresData($scores->segmentEventId, $scores->weightHundredths, $final, $raw, $scores->cutSize);
    }

    /**
     * @param  list<PageantSegmentStateData>  $states
     * @param  list<EntryData>  $pageantEntries
     * @param  list<array<int, int>>  $tiebreakOrders
     * @return list<PageantPlacementData>
     */
    private function placements(array $states, array $pageantEntries, array $tiebreakOrders): array
    {
        $scores = array_values(array_filter(array_map(static fn (PageantSegmentStateData $state): ?PageantSegmentScoresData => $state->scores, $states)));

        if ($states === [] || $pageantEntries === [] || count($scores) !== count($states)) {
            return [];
        }

        $weights = array_sum(array_map(static fn (PageantSegmentScoresData $segment): int => $segment->weightHundredths, $scores));

        if ($weights !== ComputePageantRanking::WEIGHT_TOTAL_HUNDREDTHS) {
            return [];
        }

        usort($scores, static fn (PageantSegmentScoresData $left, PageantSegmentScoresData $right): int => $left->segmentEventId <=> $right->segmentEventId);

        return $this->ranking->execute(array_map(static fn (EntryData $entry): int => $entry->id, $pageantEntries), $scores, $tiebreakOrders);
    }

    private function key(EntryData $entry): string
    {
        return $entry->teamId.'|'.mb_strtolower($entry->label ?? '');
    }
}
