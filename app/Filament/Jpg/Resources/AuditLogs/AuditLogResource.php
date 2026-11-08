<?php

declare(strict_types=1);

namespace App\Filament\Jpg\Resources\AuditLogs;

use App\Filament\Components\Resources\AuditLogResourceBase;
use App\Filament\Jpg\Resources\AuditLogs\Pages\ListAuditLogEntries;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
