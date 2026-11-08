<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Actions\UnlockJudgeAccountAction;
use App\Features\Judging\DTOs\JudgeDirectoryRow;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\DisplayTime;
use App\Features\Judging\Support\JudgeDirectory;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Infolists\PinCard;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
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

final class JudgeResetToolsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Judging;

    protected static ?string $navigationLabel = 'Judge reset tools';

    protected static ?string $title = 'Judge reset tools';

    protected static ?string $slug = 'judge-reset-tools';

    protected static ?int $navigationSort = 60;

    private JudgeDirectory $directory;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('resetTools', JudgingSetup::class);
    }

    public function boot(JudgeDirectory $directory): void
    {
        $this->directory = $directory;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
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
            ->records(fn (int|string $page, int|string $recordsPerPage, ?string $search): LengthAwarePaginator => $this->paginated((int) $page, (int) $recordsPerPage, $search ?? ''))
            ->columns([
                TextColumn::make('handle')
                    ->label('Handle')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => $this->textOf($record, 'name'))
                    ->searchable(),
                TextColumn::make('affiliation')
                    ->label('Affiliation')
                    ->placeholder('None')
                    ->toggleable(),
                TextColumn::make('event')
                    ->label('Event')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->iconColor('gray'),
                TextColumn::make('pin_issued_at')
                    ->label('PIN issued')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconColor('gray')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(static fn (string $state): Heroicon => $state === 'Active' ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedUserMinus)
                    ->color(static fn (string $state): string => $state === 'Active' ? 'success' : 'gray'),
                TextColumn::make('account')
                    ->label('Account')
                    ->badge()
                    ->icon(static fn (string $state): Heroicon => $state === 'Open' ? Heroicon::OutlinedLockOpen : Heroicon::OutlinedLockClosed)
                    ->color(static fn (string $state): string => $state === 'Open' ? 'gray' : 'danger')
                    ->tooltip('Locked out after too many wrong PINs. Unlock it here or reset the PIN.'),
            ])
            ->recordActions([$this->resetPinAction(), $this->unlockAccountAction()])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedKey)
            ->emptyStateHeading('No judges')
            ->emptyStateDescription('A judge appears here once '.BrandingLabel::organizer().' assigns the judge to a judged event of the current edition.');
    }

    public function pinCardAction(): Action
    {
        return PinCard::action();
    }

    private function resetPinAction(): Action
    {
        return Action::make('resetPin')
            ->label('Reset PIN')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->visible(fn (mixed $record): bool => self::canAccess() && $this->flag($record, 'is_active'))
            ->requiresConfirmation()
            ->modalHeading(fn (mixed $record): string => 'Reset the PIN of '.$this->labelOf($record))
            ->modalDescription('A new PIN is created and shown once. The old PIN stops working at once and the open session of this judge for this event ends.')
            ->action(function (mixed $record, ResetJudgePinAction $reset): void {
                try {
                    $issued = $reset->execute(PanelActor::current(), $this->idOf($record, 'assignment_id'));
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                $this->replaceMountedAction(PinCard::NAME, PinCard::arguments($issued));
            });
    }

    private function unlockAccountAction(): Action
    {
        return Action::make('unlockAccount')
            ->label('Unlock account')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('gray')
            ->visible(fn (mixed $record): bool => self::canAccess() && $this->flag($record, 'has_lockout_state'))
            ->requiresConfirmation()
            ->modalHeading(fn (mixed $record): string => 'Unlock the account of '.$this->labelOf($record))
            ->modalDescription('The failed attempts are cleared and the judge can try the PIN again at once. The unlock is recorded in the audit log.')
            ->action(function (mixed $record, UnlockJudgeAccountAction $unlock): void {
                try {
                    $unlock->execute(PanelActor::current(), $this->idOf($record, 'judge_id'));
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Account unlocked')->send();
            });
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginated(int $page, int $perPage, string $search): LengthAwarePaginator
    {
        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $rows = $this->directory->rows($search);
        $records = [];

        foreach (array_slice($rows, ($page - 1) * $perPage, $perPage) as $row) {
            $records[$row->assignmentId] = $this->record($row);
        }

        return new LengthAwarePaginator($records, count($rows), $perPage, $page);
    }

    /**
     * @return array<string, mixed>
     */
    private function record(JudgeDirectoryRow $row): array
    {
        $timezone = DisplayTime::timezone();

        return [
            'assignment_id' => $row->assignmentId,
            'judge_id' => $row->judgeId,
            'handle' => $row->handle,
            'name' => $row->name,
            'affiliation' => $row->affiliation,
            'event' => $row->eventName,
            'pin_issued_at' => $row->pinIssuedAt->setTimezone($timezone)->format('j M Y H:i'),
            'status' => $row->isActive ? 'Active' : 'Removed',
            'account' => $this->accountState($row, $timezone),
            'is_active' => $row->isActive,
            'has_lockout_state' => $row->hasLockoutState(),
        ];
    }

    private function accountState(JudgeDirectoryRow $row, string $timezone): string
    {
        return match (true) {
            $row->isLockedOut => 'Locked out until '.($row->lockedUntil?->setTimezone($timezone)->format('j M Y H:i') ?? ''),
            $row->failedAttempts > 0 => 'Failed attempts: '.$row->failedAttempts,
            $row->lockedUntil instanceof CarbonImmutable => 'Lockout expired',
            default => 'Open',
        };
    }

    private function idOf(mixed $record, string $key): int
    {
        $id = is_array($record) ? ($record[$key] ?? null) : null;

        return is_int($id) ? $id : 0;
    }

    private function flag(mixed $record, string $key): bool
    {
        return is_array($record) && ($record[$key] ?? false) === true;
    }

    private function textOf(mixed $record, string $key): string
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_string($value) ? $value : '';
    }

    private function labelOf(mixed $record): string
    {
        return is_array($record) && is_string($record['handle'] ?? null) && is_string($record['event'] ?? null)
            ? $record['handle'].' ('.$record['event'].')'
            : 'the judge';
    }
}
