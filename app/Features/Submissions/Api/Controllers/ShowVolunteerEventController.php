<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\ShowVolunteerEventAction;
use App\Features\Submissions\Api\Requests\ShowVolunteerEventRequest;
use App\Features\Submissions\Api\Resources\VolunteerEventResource;

final class ShowVolunteerEventController
{
    public function __invoke(ShowVolunteerEventRequest $request, int $event, ShowVolunteerEventAction $action): VolunteerEventResource
    {
        return new VolunteerEventResource($action->execute($request->actor(), $event));
    }
}
