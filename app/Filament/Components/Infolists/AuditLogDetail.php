<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Audit\Models\AuditLogEntry;
use Filament\Schemas\Schema;

final class AuditLogDetail
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(AuditLogEntry::getInfolist());
    }
}
