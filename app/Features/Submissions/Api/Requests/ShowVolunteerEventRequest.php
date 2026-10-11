<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

final class ShowVolunteerEventRequest extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
