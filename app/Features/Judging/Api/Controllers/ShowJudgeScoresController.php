<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\ShowJudgeScoresAction;
use App\Features\Judging\Api\Requests\ReadJudgeRequest;
use App\Features\Judging\Api\Resources\JudgeScoresResource;

final class ShowJudgeScoresController
{
    public function __invoke(ReadJudgeRequest $request, int $round, ShowJudgeScoresAction $action): JudgeScoresResource
    {
        return new JudgeScoresResource($action->execute($request->actor(), $request->context(), $round));
    }
}
