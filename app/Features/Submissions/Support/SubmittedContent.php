<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;

final class SubmittedContent
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public static function matches(
        ResultVersionData $existing,
        int $eventId,
        ?int $roundId,
        array $entries,
        ?string $remarks,
        int $photosExpected,
    ): bool {
        return $existing->eventId === $eventId
            && $existing->roundId === $roundId
            && $existing->remarks === $remarks
            && $existing->photosExpected === $photosExpected
            && self::byEntry($existing->entries) === self::byEntry($entries);
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<int, array{status: string, rank: int|null, raw: int|null, periods: list<int>|null}>
     */
    private static function byEntry(array $entries): array
    {
        $keyed = [];

        foreach ($entries as $entry) {
            $keyed[$entry->eventEntryId] = [
                'status' => $entry->status->value,
                'rank' => $entry->rank,
                'raw' => $entry->rawScoreThousandths,
                'periods' => $entry->periodScores,
            ];
        }

        ksort($keyed);

        return $keyed;
    }
}
