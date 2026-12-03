<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\AuditLogs\Pages;

use App\Filament\Components\Pages\ListAuditLogEntriesBase;
use App\Filament\Organizer\Resources\AuditLogs\AuditLogResource;

final class ListAuditLogEntries extends ListAuditLogEntriesBase
{
    protected static string $resource = AuditLogResource::class;

    public function getSubheading(): string
    {
        return "Changes to this edition's events, results, standings, slides and directory. Entries cannot be edited or removed.";
    }
}
