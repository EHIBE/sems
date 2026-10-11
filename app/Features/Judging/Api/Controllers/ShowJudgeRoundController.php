<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\ShowJudgeRoundAction;
use App\Features\Judging\Api\Requests\ReadJudgeRequest;
use App\Features\Judging\Api\Resources\JudgeRoundResource;

final class ShowJudgeRoundController
{
    public function __invoke(ReadJudgeRequest $request, int $round, ShowJudgeRoundAction $action): JudgeRoundResource
    {
        return new JudgeRoundResource($action->execute($request->actor(), $request->context(), $round));
    }
}
