<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Support;

use Filament\Resources\Pages\ListRecords;

abstract class ListAuditLogEntriesBase extends ListRecords
{
    public function getTableRecordsPerPage(): int
    {
        $perPage = parent::getTableRecordsPerPage();

        if (! is_numeric($perPage) || (int) $perPage < 1) {
            return AuditLogTable::DEFAULT_PER_PAGE;
        }

        return min((int) $perPage, AuditLogTable::MAX_PER_PAGE);
    }
}
