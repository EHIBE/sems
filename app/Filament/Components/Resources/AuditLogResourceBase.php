<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Components\Infolists\AuditLogDetail;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Tables\AuditLogTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<AuditLogEntry>
 */
abstract class AuditLogResourceBase extends Resource
{
    protected static ?string $model = AuditLogEntry::class;

    protected static ?string $slug = 'audit-log';

    protected static ?string $modelLabel = 'audit entry';

    protected static ?string $pluralModelLabel = 'audit log';

    protected static ?string $navigationLabel = 'Audit log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?int $navigationSort = 80;

    protected static bool $isGloballySearchable = false;

    public static function table(Table $table): Table
    {
        return AuditLogTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AuditLogDetail::configure($schema);
    }

    public static function getRecordTitle(?Model $record): string
    {
        if (! $record instanceof AuditLogEntry) {
            return 'Audit entry';
        }

        return 'Audit entry #'.$record->id;
    }
}
