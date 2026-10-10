<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Controllers;

use App\Features\Judging\Actions\LoginJudgeAction;
use App\Features\Judging\Api\Requests\LoginJudgeRequest;
use App\Features\Judging\Api\Resources\JudgeTokenResource;

final class LoginJudgeController
{
    public function __invoke(LoginJudgeRequest $request, LoginJudgeAction $action): JudgeTokenResource
    {
        return new JudgeTokenResource($action->execute($request->toData()));
    }
}
