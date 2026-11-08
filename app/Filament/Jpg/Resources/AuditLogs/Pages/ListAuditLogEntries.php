<?php

declare(strict_types=1);

namespace App\Filament\Jpg\Resources\AuditLogs\Pages;

use App\Filament\Components\Pages\ListAuditLogEntriesBase;
use App\Filament\Jpg\Resources\AuditLogs\AuditLogResource;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;
}
