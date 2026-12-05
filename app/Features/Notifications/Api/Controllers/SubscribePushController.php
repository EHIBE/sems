<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Controllers;

use App\Features\Notifications\Actions\SubscribePushAction;
use App\Features\Notifications\Api\Requests\SubscribePushRequest;
use App\Features\Notifications\Api\Resources\PushSubscriptionResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class SubscribePushController
{
    public function __invoke(SubscribePushRequest $request, SubscribePushAction $action): JsonResponse
    {
        $subscription = $action->execute($request->actor(), $request->toData());

        return new PushSubscriptionResource($subscription)->response()
            ->setStatusCode($subscription->created ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
