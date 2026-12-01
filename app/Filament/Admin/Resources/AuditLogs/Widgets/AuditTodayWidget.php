<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\AuditLogs\Widgets;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Admin\Resources\AuditLogs\AuditLogResource;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Shared\Audit\AuditAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class AuditTodayWidget extends ReadingRowsWidget
{
    public static function canView(): bool
    {
        return AuditLogResource::canViewAny();
    }

    protected function heading(): string
    {
        return 'Audit log today';
    }

    protected function description(): string
    {
        return 'Every edition, Manila day. Filter the log by the Denied action to see each attempt.';
    }

    protected function rows(): array
    {
        $entries = $this->todayEntries()->count();
        $denied = $this->todayEntries()->where('action', AuditAction::AuthDenied)->count();

        return [
            $this->row('Denied attempts', $denied, $denied === 0 ? 'Nobody was refused today' : 'Someone tried an action their role does not allow', Heroicon::OutlinedShieldExclamation, 'danger'),
            $this->row('Entries', $entries, 'Recorded today', Heroicon::OutlinedClipboardDocumentList),
        ];
    }

    /**
     * @return Builder<AuditLogEntry>
     */
    private function todayEntries(): Builder
    {
        return AuditLogEntry::query()->whereBetween('occurred_at', $this->today());
    }
}
