<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Jpg\Resources;

use App\Features\Audit\Filament\Jpg\Resources\AuditLogResource\Pages\ListAuditLogEntries;
use App\Features\Audit\Filament\Support\AuditLogResourceBase;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
