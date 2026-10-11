<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\Actions\ReportForfeitAction;
use App\Features\Submissions\DTOs\ReportForfeitData;

final class ReportForfeitRequest extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'event_entry_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:'.ReportForfeitAction::REASON_MIN_LENGTH, 'max:'.ReportForfeitAction::REASON_MAX_LENGTH],
        ];
    }

    public function toData(int $eventId): ReportForfeitData
    {
        return new ReportForfeitData(
            eventId: $eventId,
            eventEntryId: ResultPayload::integer($this->validated('event_entry_id'), 0) ?? 0,
            reason: ResultPayload::text($this->validated('reason')) ?? '',
        );
    }
}
