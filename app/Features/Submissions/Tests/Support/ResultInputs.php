<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\EditResultData;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use Carbon\CarbonImmutable;

final class ResultInputs
{
    /**
     * @param  array<int, int>  $entryIds  Event entry ids in the order they finished, first is rank 1
     * @return array<int, ResultEntryData>
     */
    public static function ranked(array $entryIds): array
    {
        $entries = [];

        foreach (array_values($entryIds) as $position => $entryId) {
            $entries[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 1, null);
        }

        return $entries;
    }

    /**
     * @param  array<int, int>  $entryIds
     * @return array<int, ResultEntryData>
     */
    public static function scored(array $entryIds, int $firstScoreThousandths = 78000): array
    {
        $entries = [];

        foreach (array_values($entryIds) as $position => $entryId) {
            $entries[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 1, $firstScoreThousandths - ($position * 1500));
        }

        return $entries;
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public static function newResult(
        int $eventId,
        array $entries,
        ?int $roundId = null,
        ?string $clientUuid = null,
        ?string $remarks = null,
        int $photosExpected = 0,
        ?CarbonImmutable $clientCreatedAt = null,
    ): NewResultData {
        return new NewResultData($eventId, $roundId, $clientUuid, $clientCreatedAt, $entries, $remarks, $photosExpected);
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public static function edit(
        int $versionId,
        int $expectedVersionNumber,
        array $entries,
        ?string $clientUuid = null,
        ?string $remarks = null,
        int $photosExpected = 0,
    ): EditResultData {
        return new EditResultData($versionId, $expectedVersionNumber, $clientUuid, null, $entries, $remarks, $photosExpected);
    }
}
