<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Support\Clock;

final readonly class ResultVersionWriter
{
    public function __construct(private Clock $clock) {}

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function write(NewVersionValues $values, array $entries): ResultVersion
    {
        $version = new ResultVersion;
        $version->fill([
            'event_id' => $values->eventId,
            'round_id' => $values->roundId,
            'version_number' => $this->nextNumber($values->eventId, $values->roundId),
            'state' => $values->state,
            'corrected' => $values->corrected,
            'client_uuid' => $values->clientUuid,
            'created_by' => $values->createdBy,
            'remarks' => $values->remarks,
            'client_created_at' => $values->clientCreatedAt?->utc(),
            'photos_expected' => $values->photosExpected,
            'reopened_from_id' => $values->reopenedFromId,
            'submitted_at' => $values->submittedAt?->utc(),
            'approved_at' => $values->approvedAt?->utc(),
            'release_at' => $values->releaseAt?->utc(),
        ]);
        $version->save();

        $this->insertEntries($version->id, $entries);

        return $version;
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    private function insertEntries(int $versionId, array $entries): void
    {
        $createdAt = $this->clock->now()->utc();
        $rows = [];

        foreach ($entries as $entry) {
            $rows[] = [
                'result_version_id' => $versionId,
                'event_entry_id' => $entry->eventEntryId,
                'status' => $entry->status->value,
                'rank' => $entry->rank,
                'raw_score' => RawScore::toStored($entry->rawScoreThousandths),
                'period_scores' => $entry->periodScores === null ? null : json_encode($entry->periodScores, JSON_THROW_ON_ERROR),
                'created_at' => $createdAt,
            ];
        }

        ResultEntry::query()->insert($rows);
    }

    private function nextNumber(int $eventId, ?int $roundId): int
    {
        $latest = ResultVersion::inScope($eventId, $roundId)->max('version_number');

        return (is_numeric($latest) ? (int) $latest : 0) + 1;
    }
}
