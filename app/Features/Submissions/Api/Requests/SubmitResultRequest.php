<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\Support\UuidV4;

final class SubmitResultRequest extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'string', 'regex:'.UuidV4::PATTERN],
            'round_id' => ['nullable', 'integer', 'min:1'],
            ...ResultPayload::rules(),
        ];
    }

    public function toData(int $eventId): NewResultData
    {
        return new NewResultData(
            eventId: $eventId,
            roundId: ResultPayload::integer($this->validated('round_id')),
            clientUuid: ResultPayload::text($this->validated('client_uuid')),
            clientCreatedAt: ResultPayload::moment($this->validated('client_created_at')),
            entries: ResultPayload::entries($this->validated('entries')),
            remarks: ResultPayload::text($this->validated('remarks')),
            photosExpected: ResultPayload::integer($this->validated('photos_expected'), 0) ?? 0,
        );
    }
}
