<?php

declare(strict_types=1);

namespace App\Features\Events\Api\Controllers;

use App\Features\Events\Actions\ListVolunteerAssignmentsAction;
use App\Features\Events\Api\Requests\ListVolunteerAssignmentsRequest;
use App\Features\Events\Api\Resources\VolunteerAssignmentResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListVolunteerAssignmentsController
{
    public function __invoke(ListVolunteerAssignmentsRequest $request, ListVolunteerAssignmentsAction $action): AnonymousResourceCollection
    {
        return VolunteerAssignmentResource::collection($action->execute($request->actor(), $request->bucket()));
    }
}
