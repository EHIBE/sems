<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\ListJudgeAssignmentsAction;
use App\Features\Judging\Api\Requests\ReadJudgeRequest;
use App\Features\Judging\Api\Resources\JudgeEventResource;

final class ListJudgeAssignmentsController
{
    public function __invoke(ReadJudgeRequest $request, ListJudgeAssignmentsAction $action): JudgeEventResource
    {
        return new JudgeEventResource($action->execute($request->actor(), $request->context()));
    }
}
