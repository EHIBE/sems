<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Api\Controllers;

use App\Features\PublicRanking\Actions\ShowPublishedSnapshotAction;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Shared\Settings\Branding;
use Inertia\Inertia;
use Inertia\Response;

final class RankingPageController
{
    public function __invoke(ShowPublishedSnapshotAction $action, Branding $branding): Response
    {
        $snapshot = $action->execute();

        return Inertia::render('Ranking', [
            'snapshot' => $snapshot instanceof PublishedSnapshotData ? $snapshot->payload : null,
            'branding' => $branding->publicData(),
        ]);
    }
}
