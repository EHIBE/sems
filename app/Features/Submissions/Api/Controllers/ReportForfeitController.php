<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\ReportForfeitAction;
use App\Features\Submissions\Api\Requests\ReportForfeitRequest;
use App\Features\Submissions\Api\Resources\ForfeitReportResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ReportForfeitController
{
    public function __invoke(ReportForfeitRequest $request, int $event, ReportForfeitAction $action): JsonResponse
    {
        $report = $action->execute($request->actor(), $request->toData($event));

        return new ForfeitReportResource($report)->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
