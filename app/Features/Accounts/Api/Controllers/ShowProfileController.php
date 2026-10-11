<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Controllers;

use App\Features\Accounts\Actions\ShowProfileAction;
use App\Features\Accounts\Api\Requests\ShowProfileRequest;
use App\Features\Accounts\Api\Resources\ProfileResource;

final class ShowProfileController
{
    public function __invoke(ShowProfileRequest $request, ShowProfileAction $action): ProfileResource
    {
        return new ProfileResource($action->execute($request->actor(), $request->abilities()));
    }
}
