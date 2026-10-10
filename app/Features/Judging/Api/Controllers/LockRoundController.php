<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\LockRoundAction;
use App\Features\Judging\Api\Requests\ReadJudgeRequest;
use App\Features\Judging\Api\Resources\JudgeLockResource;
use App\Features\Judging\DTOs\LockRoundData;

final class LockRoundController
{
    public function __invoke(ReadJudgeRequest $request, int $round, LockRoundAction $action): JudgeLockResource
    {
        return new JudgeLockResource($action->execute($request->actor(), new LockRoundData($request->context(), $round)));
    }
}
