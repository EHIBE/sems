<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Controllers;

use App\Features\Accounts\Actions\LogoutAction;
use App\Features\Accounts\Api\Requests\LogoutRequest;
use Illuminate\Http\Response;

final class LogoutController
{
    public function __invoke(LogoutRequest $request, LogoutAction $action): Response
    {
        $action->execute($request->actor(), $request->accessToken());

        return new Response(status: 204);
    }
}
