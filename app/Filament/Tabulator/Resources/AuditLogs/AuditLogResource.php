<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\AuditLogs;

use App\Filament\Components\Resources\AuditLogResourceBase;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
