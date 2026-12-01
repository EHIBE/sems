<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Admin\Resources\AuditLogs\AuditLogResource;
use App\Filament\Components\Labels\AuditLogLabels;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class RecentActivityWidget extends TableWidget
{
    private const int LATEST = 8;

    protected static ?int $sort = 90;

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 2, 'xl' => 2];

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor
            && $user->toActorData()->hasRole(Role::Admin)
            && Gate::forUser($user)->allows('viewAny', AuditLogEntry::class);
    }

    public function table(Table $table): Table
    {
        $timezone = config()->string('sems.display_timezone');

        return $table
            ->heading('Recent activity')
            ->description('The '.self::LATEST.' latest audit entries, newest first.')
            ->query(fn (): Builder => $this->entries())
            ->columns([
                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->formatStateUsing(static fn (AuditAction $state): string => AuditLogLabels::action($state))
                    ->color(static fn (AuditAction $state): string => AuditLogLabels::actionColor($state))
                    ->icon(static fn (AuditAction $state): Heroicon => AuditLogLabels::actionIcon($state)),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(static fn (AuditSubject $state): string => AuditLogLabels::subjectType($state))
                    ->placeholder('No subject'),
                TextColumn::make('actor_type')
                    ->label('Actor kind')
                    ->badge()
                    ->formatStateUsing(static fn (ActorKind $state): string => AuditLogLabels::actorKind($state))
                    ->color(static fn (ActorKind $state): string => AuditLogLabels::actorKindColor($state))
                    ->icon(static fn (ActorKind $state): Heroicon => AuditLogLabels::actorKindIcon($state))
                    ->visibleFrom('md'),
                TextColumn::make('occurred_at')
                    ->label('When')
                    ->dateTime('j M, H:i', $timezone)
                    ->icon(Heroicon::OutlinedClock)
                    ->tooltip('Shown in '.$timezone.' time'),
            ])
            ->headerActions([
                Action::make('openAuditLog')
                    ->label('Open audit log')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('gray')
                    ->url(fn (): string => AuditLogResource::getUrl()),
            ])
            ->emptyState(static fn (Table $table): View => view('filament.widgets.table-empty-state', [
                'icon' => $table->getEmptyStateIcon(),
                'heading' => $table->getEmptyStateHeading(),
                'description' => $table->getEmptyStateDescription(),
            ]))
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading('No activity recorded yet')
            ->emptyStateDescription('State changes and denied attempts appear here as soon as they are recorded.');
    }

    /**
     * @return Builder<AuditLogEntry>
     */
    private function entries(): Builder
    {
        $query = AuditLogEntry::query();

        if (! self::canView()) {
            return $query->whereKey([]);
        }

        return $query
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(self::LATEST);
    }
}
