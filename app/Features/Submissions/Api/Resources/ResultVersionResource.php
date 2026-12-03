<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Resources;

use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\VolunteerResultData;
use App\Features\Submissions\Support\DisplayTime;
use App\Features\Submissions\Support\RawScore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ResultVersionResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly VolunteerResultData $result)
    {
        parent::__construct($result);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $version = $this->result->version;

        return [
            'id' => $version->id,
            'event_id' => $version->eventId,
            'version_number' => $version->versionNumber,
            'round_id' => $version->roundId,
            'state' => $version->state->value,
            'corrected' => $version->corrected,
            'entries' => array_map($this->entry(...), $version->entries),
            'remarks' => $version->remarks,
            'photos_expected' => $version->photosExpected,
            'photos_pending' => $version->photosPending(),
            'submitted_at' => DisplayTime::iso($version->submittedAt),
            'rejection_reason' => $this->result->rejectionReason,
        ];
    }

    /**
     * @return array{event_entry_id: int, status: string, rank: int|null, raw_score: int|float|null, period_scores: list<int>|null}
     */
    private function entry(ResultEntryData $entry): array
    {
        return [
            'event_entry_id' => $entry->eventEntryId,
            'status' => $entry->status->value,
            'rank' => $entry->rank,
            'raw_score' => RawScore::toNumber($entry->rawScoreThousandths),
            'period_scores' => $entry->periodScores,
        ];
    }
}
