<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\AuditLogs\Pages;

use App\Filament\Components\Pages\ListAuditLogEntriesBase;
use App\Filament\Tabulator\Resources\AuditLogs\AuditLogResource;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;
}
