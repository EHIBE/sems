<?php

declare(strict_types=1);

namespace App\Filament\Components\Widgets;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Queries\EditionScope;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

abstract class DeductionReportStatusWidgetBase extends ReadingRowsWidget
{
    /**
     * @return list<DeductionReportStatus>
     */
    abstract protected function statuses(): array;

    abstract protected function pendingDetail(): string;

    protected function heading(): string
    {
        return 'Deduction reports';
    }

    protected function description(): string
    {
        return 'Reports filed in the current edition, by status.';
    }

    protected function rows(): array
    {
        $counts = [];

        foreach (EditionScope::apply(DeductionReport::query())->pluck('status') as $status) {
            if ($status instanceof DeductionReportStatus) {
                $counts[$status->value] = ($counts[$status->value] ?? 0) + 1;
            }
        }

        return array_map(fn (DeductionReportStatus $status): array => $this->row(
            $status->getLabel(),
            $counts[$status->value] ?? 0,
            $status->isPending() ? $this->pendingDetail() : 'In the current edition',
            $this->icon($status->getIcon()),
            $status->getColor(),
        ), $this->statuses());
    }

    private function icon(BackedEnum $icon): Heroicon
    {
        return $icon instanceof Heroicon ? $icon : Heroicon::OutlinedDocumentText;
    }
}
