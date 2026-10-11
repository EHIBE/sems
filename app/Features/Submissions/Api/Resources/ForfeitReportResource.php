<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Resources;

use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ForfeitReportResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly ForfeitReportData $report)
    {
        parent::__construct($report);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->report->id,
            'event_id' => $this->report->eventId,
            'event_entry_id' => $this->report->eventEntryId,
            'reason' => $this->report->reason,
            'status' => $this->report->status->value,
            'created_at' => DisplayTime::iso($this->report->createdAt),
        ];
    }
}
