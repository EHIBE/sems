<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Api\Controllers;

use App\Features\PublicRanking\Actions\ServeBoardSnapshotAction;
use App\Features\PublicRanking\DTOs\SnapshotDocument;
use App\Features\PublicRanking\Support\SnapshotResponder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class BoardStandingsController
{
    public function __invoke(Request $request, ServeBoardSnapshotAction $action, SnapshotResponder $responder): Response
    {
        $document = $action->execute();

        if (! $document instanceof SnapshotDocument) {
            return $responder->missing();
        }

        return $responder->respond($request, $document->version, $document->json);
    }
}
