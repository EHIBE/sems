<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\EditResultAction;
use App\Features\Submissions\Api\Requests\EditResultRequest;
use App\Features\Submissions\Api\Resources\ResultVersionResource;
use App\Features\Submissions\DTOs\VolunteerResultData;
use Illuminate\Http\JsonResponse;

final class EditResultController
{
    public function __invoke(EditResultRequest $request, int $version, EditResultAction $action): JsonResponse
    {
        $edited = $action->execute($request->actor(), $request->toData($version));

        return new ResultVersionResource(new VolunteerResultData($edited))->response();
    }
}
