<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Judging\DTOs\UnlockRequestRow;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Support\DisplayTime;
use App\Features\Judging\Support\UnlockRequestBoard;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

abstract class UnlockRequestsPageBase extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Judging;

    protected static ?string $navigationLabel = 'Unlock requests';

    protected static ?string $title = 'Unlock requests';

    protected static ?string $slug = 'unlock-requests';

    protected static ?int $navigationSort = 50;

    private UnlockRequestBoard $board;

    public static function canAccess(): bool
    {
        return static::allows('viewAny');
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $pending = count(array_filter(
            resolve(UnlockRequestBoard::class)->rows(),
            static fn (UnlockRequestRow $row): bool => $row->status === UnlockRequestStatus::Pending,
        ));

        return $pending === 0 ? null : (string) $pending;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Unlock requests waiting for '.BrandingLabel::tabulator();
    }

    public function boot(UnlockRequestBoard $board): void
    {
        $this->board = $board;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->paginated((int) $page, (int) $recordsPerPage))
            ->columns([
                TextColumn::make('requested_at')
                    ->label('Requested')
                    ->icon(Heroicon::OutlinedClock)
                    ->iconColor('gray')
                    ->visibleFrom('md'),
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['round'] ?? null) ? $record['round'] : ''),
                TextColumn::make('judge')
                    ->label('Judge')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconColor('gray'),
                TextColumn::make('requested_by')
                    ->label('Requested by')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->iconColor('gray')
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('reason')->label('Reason')->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => $this->statusOf($record)?->getIcon())
                    ->color(fn (mixed $record): string => $this->statusOf($record)?->getColor() ?? 'gray'),
                TextColumn::make('answer')
                    ->label('Answer')
                    ->wrap()
                    ->placeholder('Not answered')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions(RowActionGroup::wrap($this->answerActions()))
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedInboxArrowDown)
            ->emptyStateHeading('No unlock requests')
            ->emptyStateDescription('A request from '.BrandingLabel::organizer().' to unlock a judge appears here until '.BrandingLabel::tabulator().' answers it.');
    }

    /**
     * @return array<int, Action>
     */
    protected function answerActions(): array
    {
        return [];
    }

    protected static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, UnlockRequest::class);
    }

    protected function requestIdOf(mixed $record): int
    {
        $id = is_array($record) ? ($record['request_id'] ?? null) : null;

        return is_int($id) ? $id : 0;
    }

    protected function statusOf(mixed $record): ?UnlockRequestStatus
    {
        $value = is_array($record) ? ($record['status_value'] ?? null) : null;

        return is_string($value) ? UnlockRequestStatus::tryFrom($value) : null;
    }

    protected function labelOf(mixed $record): string
    {
        return is_array($record) && is_string($record['judge'] ?? null) && is_string($record['round'] ?? null)
            ? $record['judge'].' - '.$record['round']
            : 'Request';
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginated(int $page, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $rows = $this->board->rows();
        $records = [];

        foreach (array_slice($rows, ($page - 1) * $perPage, $perPage) as $row) {
            $records[$row->id] = $this->record($row);
        }

        return new LengthAwarePaginator($records, count($rows), $perPage, $page);
    }

    /**
     * @return array<string, mixed>
     */
    private function record(UnlockRequestRow $row): array
    {
        $timezone = DisplayTime::timezone();

        return [
            'request_id' => $row->id,
            'requested_at' => $row->requestedAt->setTimezone($timezone)->format('j M Y H:i'),
            'event' => $row->eventName,
            'round' => $row->roundName,
            'judge' => $row->judgeHandle,
            'requested_by' => $row->requestedBy,
            'reason' => $row->reason,
            'status' => $row->status->label(),
            'status_value' => $row->status->value,
            'is_pending' => $row->status === UnlockRequestStatus::Pending,
            'answer' => $row->answeredBy === null ? null : $row->answeredBy.' ('.($row->answeredAt?->setTimezone($timezone)->format('j M Y H:i') ?? '').'): '.($row->answerReason ?? ''),
        ];
    }
}
