<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\SaveJudgeScoresAction;
use App\Features\Judging\Api\Requests\SaveJudgeScoresRequest;
use App\Features\Judging\Api\Resources\JudgeScoresResource;

final class SaveJudgeScoresController
{
    public function __invoke(SaveJudgeScoresRequest $request, int $round, SaveJudgeScoresAction $action): JudgeScoresResource
    {
        return new JudgeScoresResource($action->execute($request->actor(), $request->toData($round)));
    }
}
