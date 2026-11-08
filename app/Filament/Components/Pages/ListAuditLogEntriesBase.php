<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Filament\Components\Tables\AuditLogTable;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

abstract class ListAuditLogEntriesBase extends ListRecords
{
    public function getSubheading(): string|Htmlable|null
    {
        return 'An append only record of every state change and every denied privileged attempt. Entries cannot be edited or removed.';
    }

    public function getTableRecordsPerPage(): int
    {
        $perPage = parent::getTableRecordsPerPage();

        if (! is_numeric($perPage) || (int) $perPage < 1) {
            return AuditLogTable::DEFAULT_PER_PAGE;
        }

        return min((int) $perPage, AuditLogTable::MAX_PER_PAGE);
    }
}
