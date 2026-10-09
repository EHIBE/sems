<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Controllers;

use App\Features\Accounts\Actions\LoginVolunteerAction;
use App\Features\Accounts\Api\Requests\LoginVolunteerRequest;
use App\Features\Accounts\Api\Resources\IssuedTokenResource;

final class LoginVolunteerController
{
    public function __invoke(LoginVolunteerRequest $request, LoginVolunteerAction $action): IssuedTokenResource
    {
        return new IssuedTokenResource($action->execute($request->toData()));
    }
}
