<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Api\Requests\SubmitResultRequest;
use App\Features\Submissions\Api\Resources\ResultVersionResource;
use App\Features\Submissions\DTOs\VolunteerResultData;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class SubmitResultController
{
    public function __invoke(SubmitResultRequest $request, int $event, SubmitResultAction $action): JsonResponse
    {
        $version = $action->execute($request->actor(), $request->toData($event));

        return new ResultVersionResource(new VolunteerResultData($version))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
