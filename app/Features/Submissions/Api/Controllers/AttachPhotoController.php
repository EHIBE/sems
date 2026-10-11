<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\AttachPhotoAction;
use App\Features\Submissions\Api\Requests\AttachPhotoRequest;
use App\Features\Submissions\Api\Resources\AttachmentResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class AttachPhotoController
{
    public function __invoke(AttachPhotoRequest $request, int $version, AttachPhotoAction $action): JsonResponse
    {
        $attachment = $action->execute($request->actor(), $request->toData($version));

        return new AttachmentResource($attachment)->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
