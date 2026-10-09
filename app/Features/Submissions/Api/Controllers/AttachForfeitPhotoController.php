<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\AttachForfeitPhotoAction;
use App\Features\Submissions\Api\Requests\AttachForfeitPhotoRequest;
use App\Features\Submissions\Api\Resources\AttachmentResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class AttachForfeitPhotoController
{
    public function __invoke(AttachForfeitPhotoRequest $request, int $report, AttachForfeitPhotoAction $action): JsonResponse
    {
        $attachment = $action->execute($request->actor(), $request->toData($report));

        return new AttachmentResource($attachment)->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
