<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;

final class RankAdjuster
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return list<ResultEntryData> The entries with one entry set to a status, and the ranks of the others closed up when the event closes the gap
     */
    public static function withStatus(array $entries, int $entryId, EntryStatus $status, ForfeitPolicy $policy): array
    {
        $changed = [];

        foreach ($entries as $entry) {
            $isChanged = $entry->eventEntryId === $entryId;
            $changed[] = new ResultEntryData(
                $entry->eventEntryId,
                $isChanged ? $status : $entry->status,
                ! $isChanged || $status->isCompeting() ? $entry->rank : null,
                $entry->rawScoreThousandths,
                $status->isCompeting() ? $entry->periodScores : null,
            );
        }

        return $policy === ForfeitPolicy::CloseGap ? self::closeGap($changed) : $changed;
    }

    /**
     * @param  list<ResultEntryData>  $entries
     * @return list<ResultEntryData>
     */
    private static function closeGap(array $entries): array
    {
        $ranks = [];

        foreach ($entries as $entry) {
            if ($entry->status->isCompeting() && $entry->rank !== null) {
                $ranks[] = $entry->rank;
            }
        }

        $closed = [];

        foreach ($entries as $entry) {
            $own = $entry->rank;

            if (! $entry->status->isCompeting() || $own === null) {
                $closed[] = $entry;

                continue;
            }

            $better = count(array_filter($ranks, static fn (int $rank): bool => $rank < $own));
            $closed[] = new ResultEntryData($entry->eventEntryId, $entry->status, $better + 1, $entry->rawScoreThousandths, $entry->periodScores);
        }

        return $closed;
    }
}
