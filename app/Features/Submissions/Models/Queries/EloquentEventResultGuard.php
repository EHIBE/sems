<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultVersion;

final readonly class EloquentEventResultGuard implements EventResultGuard
{
    public function hasResults(int $eventId): bool
    {
        $reports = ForfeitReport::query()->select('event_id')->where('event_id', $eventId)->toBase();

        return ResultVersion::query()
            ->select('event_id')
            ->where('event_id', $eventId)
            ->union($reports)
            ->exists();
    }
}
