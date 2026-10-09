<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\ShowAttachmentAction;
use App\Features\Submissions\DTOs\AttachmentFileData;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShowAttachmentController
{
    public function __invoke(Request $request, int $attachment, ShowAttachmentAction $action, Filesystems $filesystems): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof Actor) {
            throw new AuthenticationException;
        }

        try {
            $file = $action->execute($user->toActorData(), $attachment);
        } catch (ProblemException $problemException) {
            abort($problemException->problemType()->status());
        }

        return $this->stream($filesystems, $file);
    }

    private function stream(Filesystems $filesystems, AttachmentFileData $file): StreamedResponse
    {
        $stream = $filesystems->disk($file->disk)->readStream($file->path);

        if (! is_resource($stream)) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return new StreamedResponse(
            static function () use ($stream): void {
                fpassthru($stream);
                fclose($stream);
            },
            Response::HTTP_OK,
            [
                'Content-Type' => $file->mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}
