<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Controllers;

use App\Features\Submissions\Actions\ListVolunteerResultsAction;
use App\Features\Submissions\Api\Requests\ListVolunteerResultsRequest;
use App\Features\Submissions\Api\Resources\ResultVersionResource;
use App\Features\Submissions\Support\DisplayTime;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListVolunteerResultsController
{
    public function __invoke(ListVolunteerResultsRequest $request, ListVolunteerResultsAction $action): AnonymousResourceCollection
    {
        $page = $action->execute($request->actor(), $request->toData());

        return ResultVersionResource::collection($page->items)->additional([
            'meta' => [
                'next_cursor' => $page->nextCursor,
                'latest' => DisplayTime::iso($page->latestChangeAt),
            ],
        ]);
    }
}
