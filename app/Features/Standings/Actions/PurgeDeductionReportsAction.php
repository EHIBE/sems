<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Support\DeductionReportPhotos;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(31)]
final readonly class PurgeDeductionReportsAction implements RehearsalPurger
{
    public function __construct(private DeductionReportPhotos $photos) {}

    public function execute(int $editionId): void
    {
        $reportIds = array_values(DeductionReport::query()->where('edition_id', $editionId)->get(['id'])->map(static fn (DeductionReport $report): int => $report->id)->all());

        if ($reportIds === []) {
            return;
        }

        $this->photos->detachReports($reportIds);

        DeductionReport::query()->whereKey($reportIds)->delete();
    }
}
