<?php

declare(strict_types=1);

namespace App\Features\Events\Api\Controllers;

use App\Features\Events\Models\Queries\PublicScheduleQuery;
use App\Shared\Settings\Branding;
use Inertia\Inertia;
use Inertia\Response;

final class SchedulePageController
{
    public function __invoke(PublicScheduleQuery $query, Branding $branding): Response
    {
        return Inertia::render('Schedule', [
            'schedule' => $query->forPublicEdition()?->toArray(),
            'branding' => $branding->publicData(),
        ]);
    }
}
