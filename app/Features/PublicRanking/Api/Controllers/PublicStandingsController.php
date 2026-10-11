<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Api\Controllers;

use App\Features\PublicRanking\Actions\ShowPublishedSnapshotAction;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Exceptions\SnapshotNotReleasedException;
use App\Features\PublicRanking\Support\SnapshotJson;
use App\Features\PublicRanking\Support\SnapshotResponder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PublicStandingsController
{
    public function __invoke(Request $request, ShowPublishedSnapshotAction $action, SnapshotResponder $responder, SnapshotJson $json): Response
    {
        $snapshot = $action->execute();

        if (! $snapshot instanceof PublishedSnapshotData) {
            throw SnapshotNotReleasedException::yet();
        }

        return $responder->respond($request, $snapshot->version, $json->encode($snapshot->payload));
    }
}
