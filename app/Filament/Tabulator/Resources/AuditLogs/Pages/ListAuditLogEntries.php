<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\AuditLogs\Pages;

use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Pages\ListAuditLogEntriesBase;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Tabulator\Resources\AuditLogs\AuditLogResource;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Builder;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ExportTableAction::make()
                ->report(ReportKind::AuditLog)
                ->scopeQueryUsing(static function (Builder $query, ?ReportDateRange $range): void {
                    EditionScope::apply($query);

                    if ($range instanceof ReportDateRange) {
                        $query->whereBetween('occurred_at', [$range->startsAt(), $range->endsAt()]);
                    }
                }),
        ];
    }
}
