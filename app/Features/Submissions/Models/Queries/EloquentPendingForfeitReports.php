<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Models\ForfeitReport;

final readonly class EloquentPendingForfeitReports implements PendingForfeitReports
{
    private const array COLUMNS = ['id', 'event_id', 'event_entry_id', 'reported_by', 'reason', 'status', 'created_at'];

    public function forEvents(array $eventIds): array
    {
        $ids = array_values(array_unique($eventIds));

        if ($ids === []) {
            return [];
        }

        /** @var array<int, list<ForfeitReportData>> $grouped */
        $grouped = array_fill_keys($ids, []);

        $reports = ForfeitReport::query()
            ->whereIn('event_id', $ids)
            ->where('status', ForfeitReportStatus::Reported->value)
            ->orderBy('id')
            ->get(self::COLUMNS);

        foreach ($reports as $report) {
            $grouped[$report->event_id][] = $report->toData();
        }

        return $grouped;
    }
}
