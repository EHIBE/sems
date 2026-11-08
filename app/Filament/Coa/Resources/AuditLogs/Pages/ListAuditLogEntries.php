<?php

declare(strict_types=1);

namespace App\Filament\Coa\Resources\AuditLogs\Pages;

use App\Filament\Coa\Resources\AuditLogs\AuditLogResource;
use App\Filament\Components\Pages\ListAuditLogEntriesBase;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;
}
