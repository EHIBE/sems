<?php

declare(strict_types=1);

namespace App\Filament\Coa\Resources\AuditLogs;

use App\Filament\Coa\Resources\AuditLogs\Pages\ListAuditLogEntries;
use App\Filament\Components\Resources\AuditLogResourceBase;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
