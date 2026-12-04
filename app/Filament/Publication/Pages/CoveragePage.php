<?php

declare(strict_types=1);

namespace App\Filament\Publication\Pages;

use App\Features\Coverage\Actions\AssignCoverageAction;
use App\Features\Coverage\Actions\SetEditorialStatusAction;
use App\Features\Coverage\Actions\UnassignCoverageAction;
use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\DTOs\CoverageChangeData;
use App\Features\Coverage\DTOs\RoundCoverageData;
use App\Features\Coverage\DTOs\SetEditorialStatusData;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class CoveragePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?string $navigationLabel = 'Coverage';

    protected static ?string $title = 'Coverage';

    protected static ?string $slug = 'coverage';

    protected static ?int $navigationSort = 30;

    private CoverageBoard $board;

    /**
     * @var array<int, RoundCoverageData>|null
     */
    private ?array $loaded = null;

    public static function canAccess(): bool
    {
        return self::allows('viewAny');
    }

    public static function canManage(): bool
    {
        return self::allows('create');
    }

    public function boot(CoverageBoard $board): void
    {
        $this->board = $board;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->rounds())
            ->columns([
                TextColumn::make('name')
                    ->label('Round')
                    ->description(fn (Round $record, CurrentEditionEvents $names): string => $names->name($record->event_id))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->icon(Heroicon::OutlinedClock)
                    ->dateTime('M j, g:i A', DisplayTimezone::name())
                    ->placeholder('Not scheduled')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('writers')
                    ->label('Writers')
                    ->state(fn (Round $record): string => implode(', ', $this->coverageOf($record)->writers))
                    ->placeholder('Needs a writer')
                    ->color('warning')
                    ->wrap(),
                TextColumn::make('photojournalists')
                    ->label('Photojournalists')
                    ->state(fn (Round $record): string => implode(', ', $this->coverageOf($record)->photojournalists))
                    ->placeholder('Needs a photojournalist')
                    ->color('warning')
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('editorial_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Round $record): EditorialStatus => $this->coverageOf($record)->status),
                TextColumn::make('post_url')
                    ->label('Post')
                    ->icon(Heroicon::OutlinedLink)
                    ->state(fn (Round $record): ?string => $this->coverageOf($record)->postUrl)
                    ->url(fn (Round $record): ?string => $this->coverageOf($record)->postUrl, shouldOpenInNewTab: true)
                    ->limit(28)
                    ->placeholder('None')
                    ->visibleFrom('md'),
            ])
            ->filters([
                Filter::make('day')
                    ->schema([DatePicker::make('day')->label('Day')->native(false)->default(fn (): string => $this->today())])
                    ->query(fn (Builder $query, array $data): Builder => $this->onDay($query, $data))
                    ->indicateUsing(fn (array $data): array => is_string($data['day'] ?? null) && $data['day'] !== '' ? ['Day: '.$data['day']] : []),
            ])
            ->defaultSort('starts_at')
            ->recordActions(RowActionGroup::wrap([$this->assignAction(), $this->unassignAction(), $this->statusAction()]))
            ->toolbarActions([$this->bulkAssignAction()])
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedCamera)
            ->emptyStateHeading('No rounds on this day')
            ->emptyStateDescription('Pick another day, or clear the day filter to see every round of the current edition.');
    }

    protected static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows($ability, CoverageAssignment::class);
    }

    /**
     * @return Builder<Round>
     */
    private function rounds(): Builder
    {
        return Round::query()->whereIn('event_id', resolve(CurrentEditionEvents::class)->ids());
    }

    private function today(): string
    {
        return resolve(Clock::class)->now()->setTimezone(DisplayTimezone::name())->format('Y-m-d');
    }

    /**
     * @param  Builder<Round>  $query
     * @param  array<array-key, mixed>  $data
     * @return Builder<Round>
     */
    private function onDay(Builder $query, array $data): Builder
    {
        $day = $data['day'] ?? null;

        if (! is_string($day) || $day === '') {
            return $query;
        }

        $start = CarbonImmutable::parse($day, DisplayTimezone::name())->startOfDay();

        return $query->whereBetween('starts_at', [$start->utc(), $start->endOfDay()->utc()]);
    }

    private function coverageOf(Round $round): RoundCoverageData
    {
        if ($this->loaded === null) {
            $records = $this->getTableRecords();
            $ids = [];

            foreach ($records instanceof Collection ? $records->all() : $records->items() as $record) {
                if ($record instanceof Round) {
                    $ids[] = $record->id;
                }
            }

            $this->loaded = $this->board->forRounds($ids);
        }

        return $this->loaded[$round->id] ?? $this->board->forRounds([$round->id])[$round->id];
    }

    /**
     * @return array<int, string>
     */
    private function activeStaffOptions(): array
    {
        $options = [];

        foreach (EditionScope::apply(PublicationStaff::query())->where('is_active', true)->orderBy('name')->get() as $staff) {
            $options[$staff->id] = $staff->name.' ('.$staff->role->getLabel().')';
        }

        return $options;
    }

    private function assignAction(): Action
    {
        return Action::make('assignStaff')
            ->label('Assign staff')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => self::canManage())
            ->schema([Select::make('staff')->label('Staff')->options(fn (): array => $this->activeStaffOptions())->multiple()->required()])
            ->action(function (Round $record, array $data, AssignCoverageAction $assign): void {
                $this->guarded(function () use ($record, $data, $assign): void {
                    $assign->execute(PanelActor::current(), CoverageChangeData::fromForm([$record->id], $this->list($data, 'staff')));
                    Notification::make()->success()->title('Staff assigned')->send();
                });
            });
    }

    private function bulkAssignAction(): BulkAction
    {
        return BulkAction::make('assignStaff')
            ->label('Assign staff')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => self::canManage())
            ->deselectRecordsAfterCompletion()
            ->schema([Select::make('staff')->label('Staff')->options(fn (): array => $this->activeStaffOptions())->multiple()->required()])
            ->action(function (EloquentCollection $records, array $data, AssignCoverageAction $assign): void {
                $this->guarded(function () use ($records, $data, $assign): void {
                    $assign->execute(PanelActor::current(), CoverageChangeData::fromForm($records->modelKeys(), $this->list($data, 'staff')));
                    Notification::make()->success()->title('Staff assigned')->send();
                });
            });
    }

    private function unassignAction(): Action
    {
        return Action::make('unassignStaff')
            ->label('Unassign staff')
            ->icon(Heroicon::OutlinedUserMinus)
            ->visible(fn (Round $record): bool => self::canManage() && $this->coverageOf($record)->staffIds !== [])
            ->schema(fn (Round $record): array => [
                Select::make('staff')
                    ->label('Staff')
                    ->options(fn (): array => PublicationStaff::query()->whereKey($this->coverageOf($record)->staffIds)->orderBy('name')->pluck('name', 'id')->all())
                    ->multiple()
                    ->required(),
            ])
            ->action(function (Round $record, array $data, UnassignCoverageAction $unassign): void {
                $this->guarded(function () use ($record, $data, $unassign): void {
                    $unassign->execute(PanelActor::current(), CoverageChangeData::fromForm([$record->id], $this->list($data, 'staff')));
                    Notification::make()->success()->title('Staff unassigned')->send();
                });
            });
    }

    private function statusAction(): Action
    {
        return Action::make('setEditorialStatus')
            ->label('Set editorial status')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (): bool => self::canManage())
            ->fillForm(fn (Round $record): array => [
                'status' => $this->coverageOf($record)->status->value,
                'post_url' => $this->coverageOf($record)->postUrl,
            ])
            ->schema([
                Select::make('status')->label('Status')->options(EditorialStatus::class)->native(false)->required(),
                TextInput::make('post_url')->label('Post link')->url()->startsWith('https://')->maxLength(2048)->helperText('Optional. Must be an https link.'),
            ])
            ->action(function (Round $record, array $data, SetEditorialStatusAction $setStatus): void {
                $this->guarded(function () use ($record, $data, $setStatus): void {
                    /** @var array<string, mixed> $data */
                    $setStatus->execute(PanelActor::current(), SetEditorialStatusData::fromForm($record->id, $data));
                    Notification::make()->success()->title('Editorial status saved')->send();
                });
            });
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function list(array $data, string $key): array
    {
        $value = $data[$key] ?? [];

        return is_array($value) ? $value : [];
    }

    private function guarded(callable $work): void
    {
        try {
            $work();
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();

            throw new Halt($problemException->getMessage(), $problemException->getCode(), $problemException);
        }

        $this->loaded = null;
    }
}
