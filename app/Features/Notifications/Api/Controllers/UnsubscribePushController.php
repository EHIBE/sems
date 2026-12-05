<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Controllers;

use App\Features\Notifications\Actions\UnsubscribePushAction;
use App\Features\Notifications\Api\Requests\UnsubscribePushRequest;
use Illuminate\Http\Response;

final class UnsubscribePushController
{
    public function __invoke(UnsubscribePushRequest $request, UnsubscribePushAction $action): Response
    {
        $action->execute($request->actor(), $request->toData());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
