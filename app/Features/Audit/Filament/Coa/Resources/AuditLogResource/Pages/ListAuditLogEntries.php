<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Coa\Resources\AuditLogResource\Pages;

use App\Features\Audit\Filament\Coa\Resources\AuditLogResource;
use App\Features\Audit\Filament\Support\ListAuditLogEntriesBase;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;
}
