<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\AuditLogs;

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Filament\Components\Queries\AuditActorScope;
use App\Filament\Components\Resources\AuditLogResourceBase;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('view', [$record, $record instanceof AuditLogEntry ? AuditActorScope::roleOf($record) : null]);
    }

    /**
     * @return Builder<AuditLogEntry>
     */
    public static function getEloquentQuery(): Builder
    {
        return AuditActorScope::apply(parent::getEloquentQuery(), AuditLogEntryPolicy::TABULATOR_ACTOR_ROLES, AuditLogEntryPolicy::TABULATOR_ACTOR_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
