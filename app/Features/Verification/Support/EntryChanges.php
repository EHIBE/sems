<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;

final class EntryChanges
{
    /**
     * @param  array<int, ResultEntryData>  $before
     * @param  array<int, ResultEntryData>  $after
     */
    public static function same(array $before, array $after): bool
    {
        return self::fingerprint($before) === self::fingerprint($after);
    }

    /**
     * @param  array<int, ResultEntryData>  $before
     * @param  array<int, ResultEntryData>  $after
     * @return list<int>
     */
    public static function becoming(array $before, array $after, EntryStatus $status): array
    {
        $previous = [];

        foreach ($before as $entry) {
            $previous[$entry->eventEntryId] = $entry->status;
        }

        $ids = [];

        foreach ($after as $entry) {
            if ($entry->status === $status && ($previous[$entry->eventEntryId] ?? null) !== $status) {
                $ids[] = $entry->eventEntryId;
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<int, string>
     */
    private static function fingerprint(array $entries): array
    {
        $prints = [];

        foreach ($entries as $entry) {
            $prints[$entry->eventEntryId] = $entry->status->value.'|'.($entry->rank ?? '-').'|'.($entry->rawScoreThousandths ?? '-').'|'.implode(',', $entry->periodScores ?? []);
        }

        ksort($prints);

        return $prints;
    }
}
