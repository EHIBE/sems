<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\AuditLogs;

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Filament\Components\Infolists\AuditLogDetail;
use App\Filament\Components\Queries\AuditActorScope;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Resources\AuditLogResourceBase;
use App\Filament\Components\Tables\AuditLogTable;
use App\Filament\Organizer\Resources\AuditLogs\Pages\ListAuditLogEntries;
use App\Shared\Audit\AuditSubject;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class AuditLogResource extends AuditLogResourceBase
{
    public static function getViewAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('viewScoped', AuditLogEntry::class);
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('viewScoped', [$record, $record instanceof AuditLogEntry ? AuditActorScope::roleOf($record) : null]);
    }

    /**
     * @return Builder<AuditLogEntry>
     */
    public static function getEloquentQuery(): Builder
    {
        $editionId = EditionScope::current()?->id;

        return AuditActorScope::apply(parent::getEloquentQuery(), AuditLogEntryPolicy::ORGANIZER_ACTOR_ROLES)->where(static function (Builder $query) use ($editionId): void {
            $query->where(static fn (Builder $inEdition): Builder => $inEdition->where('edition_id', $editionId ?? 0)->where(static function (Builder $readable): void {
                $readable->whereIn('subject_type', array_filter(AuditLogEntryPolicy::SCOPED_SUBJECTS, static fn (AuditSubject $subject): bool => ! in_array($subject, AuditLogEntryPolicy::RESULT_SUBJECTS, true)))
                    ->orWhere(static fn (Builder $result): Builder => $result->whereIn('subject_type', AuditLogEntryPolicy::RESULT_SUBJECTS)->whereIn('action', AuditLogEntryPolicy::OFFICIAL_RESULT_ACTIONS));
            }))
                ->orWhere(static fn (Builder $shared): Builder => $shared->whereNull('edition_id')->whereIn('subject_type', AuditLogEntryPolicy::SHARED_SUBJECTS));
        });
    }

    public static function table(Table $table): Table
    {
        return AuditLogTable::configure($table, isScoped: true);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AuditLogDetail::configure($schema, isScoped: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogEntries::route('/'),
        ];
    }
}
