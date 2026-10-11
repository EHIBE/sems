<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\Enums\ResultView;

interface OfficialResults
{
    /**
     * Final rankings only (round id null).
     * Official: the Approved or Locked version of each event.
     * Projected: the official version, or the newest Submitted or Under review version when the event has none.
     * Released: the newest version with a publication time, so a correction counts only after the release that publishes it.
     *
     * @param  array<int, int>  $eventIds
     * @return array<int, OfficialResultData> Keyed by event id. Events without a matching version are absent
     */
    public function forEvents(array $eventIds, ResultView $view): array;
}
