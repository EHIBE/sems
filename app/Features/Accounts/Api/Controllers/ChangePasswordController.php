<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Controllers;

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\Api\Requests\ChangePasswordRequest;
use Illuminate\Http\Response;

final class ChangePasswordController
{
    public function __invoke(ChangePasswordRequest $request, ChangePasswordAction $action): Response
    {
        $action->execute($request->actor(), $request->toData());

        return new Response(status: 204);
    }
}
