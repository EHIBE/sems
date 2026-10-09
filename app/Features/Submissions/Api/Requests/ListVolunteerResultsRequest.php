<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\DTOs\VolunteerResultsQueryData;

final class ListVolunteerResultsRequest extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.VolunteerResultsQueryData::MAX_LIMIT],
            'cursor' => ['sometimes', 'string', 'max:1000'],
            'since' => ['sometimes', 'date'],
        ];
    }

    public function toData(): VolunteerResultsQueryData
    {
        return new VolunteerResultsQueryData(
            limit: ResultPayload::integer($this->validated('limit'), VolunteerResultsQueryData::DEFAULT_LIMIT) ?? VolunteerResultsQueryData::DEFAULT_LIMIT,
            cursor: ResultPayload::text($this->validated('cursor')),
            since: ResultPayload::moment($this->validated('since')),
        );
    }
}
