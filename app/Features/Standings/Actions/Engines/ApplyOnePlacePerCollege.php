<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Scoring\DTOs\EntryResultData;

final readonly class ApplyOnePlacePerCollege
{
    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<int, int>  $teamByEntry  Team id keyed by event entry id
     * @return array<int, EntryResultData> The best placed entry of each college, with the colleges below moved up into the places of the entries left out
     */
    public function execute(array $entries, array $teamByEntry): array
    {
        $placed = array_values(array_filter($entries, static fn (EntryResultData $entry): bool => $entry->status->isCompeting() && $entry->rank !== null));
        usort($placed, static fn (EntryResultData $left, EntryResultData $right): int => [$left->rank, $left->entryId] <=> [$right->rank, $right->entryId]);
        $seen = [];
        $leftOut = [];

        foreach ($placed as $entry) {
            $teamId = $teamByEntry[$entry->entryId] ?? null;

            if ($teamId !== null && isset($seen[$teamId])) {
                $leftOut[$entry->entryId] = $entry->rank ?? 0;
            }

            $seen[$teamId ?? -$entry->entryId] = true;
        }

        $kept = [];

        foreach ($entries as $key => $entry) {
            if (isset($leftOut[$entry->entryId])) {
                continue;
            }

            $own = $entry->rank;
            $kept[$key] = $own === null || ! $entry->status->isCompeting()
                ? $entry
                : new EntryResultData($entry->entryId, $entry->status, $own - count(array_filter($leftOut, static fn (int $rank): bool => $rank < $own)));
        }

        return $kept;
    }
}
