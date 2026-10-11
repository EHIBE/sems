<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\DTOs\EditResultData;
use App\Features\Submissions\Support\UuidV4;

final class EditResultRequest extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'expected_version_number' => ['required', 'integer', 'min:1'],
            'client_uuid' => ['nullable', 'string', 'regex:'.UuidV4::PATTERN],
            ...ResultPayload::rules(),
        ];
    }

    public function toData(int $versionId): EditResultData
    {
        return new EditResultData(
            versionId: $versionId,
            expectedVersionNumber: ResultPayload::integer($this->validated('expected_version_number'), 0) ?? 0,
            clientUuid: ResultPayload::text($this->validated('client_uuid')),
            clientCreatedAt: ResultPayload::moment($this->validated('client_created_at')),
            entries: ResultPayload::entries($this->validated('entries')),
            remarks: ResultPayload::text($this->validated('remarks')),
            photosExpected: ResultPayload::integer($this->validated('photos_expected'), 0) ?? 0,
        );
    }
}
