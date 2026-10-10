<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use App\Features\Submissions\DTOs\ForfeitReportData;

interface PendingForfeitReports
{
    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, list<ForfeitReportData>> Every requested event id is a key, an empty list when the event has no report waiting. Only reports with the status reported, oldest first
     */
    public function forEvents(array $eventIds): array;
}
