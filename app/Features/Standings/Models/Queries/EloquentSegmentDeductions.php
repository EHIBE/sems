<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Standings\Contracts\SegmentDeductions;
use App\Features\Standings\DTOs\SegmentDeductionData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Models\DeductionReport;

final readonly class EloquentSegmentDeductions implements SegmentDeductions
{
    public function approvedFor(array $segmentIds): array
    {
        if ($segmentIds === []) {
            return [];
        }

        $deductions = [];

        $reports = DeductionReport::query()
            ->whereIn('event_id', $segmentIds)
            ->where('status', DeductionReportStatus::Approved)
            ->orderBy('id')
            ->get(['id', 'event_id', 'team_id', 'kind', 'points_tenths', 'percent_hundredths']);

        foreach ($reports as $report) {
            if ($report->event_id === null) {
                continue;
            }

            $deductions[$report->event_id][$report->team_id][] = new SegmentDeductionData($report->kind, $report->points_tenths ?? 0, $report->percent_hundredths ?? 0);
        }

        return $deductions;
    }
}
