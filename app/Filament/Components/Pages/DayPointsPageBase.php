<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsRowData;
use App\Features\Standings\Enums\DayStatus;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\DayPointsText;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Components\Support\TableReport;
use App\Shared\Authorization\Actor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Js;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

abstract class DayPointsPageBase extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Day points';

    protected static ?string $title = 'Day points';

    protected static ?string $slug = 'day-points';

    protected static ?int $navigationSort = 2;

    #[Url]
    public ?string $day = null;

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    private DayPointsQuery $dayPointsQuery;

    private ?DayPointsData $loadedDayPoints = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', StandingSnapshot::class);
    }

    public function boot(DayPointsQuery $dayPointsQuery): void
    {
        $this->dayPointsQuery = $dayPointsQuery;
        $this->loadedDayPoints = null;
    }

    public function mount(CurrentEdition $currentEdition): void
    {
        abort_unless(static::canAccess(), 403);

        $edition = $currentEdition->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';
        $this->day = $this->dayPoints()?->day;
    }

    public function updatedDay(): void
    {
        $this->loadedDayPoints = null;
        $this->day = $this->dayPoints()?->day;
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName;
    }

    public function content(Schema $schema): Schema
    {
        if ($this->editionId === null) {
            return $schema->components([
                Callout::make('There is no active or selected edition')
                    ->description('Create and activate an edition first.')
                    ->warning(),
            ]);
        }

        if ($this->dayPoints()?->isPercentage === true) {
            return $schema->components([
                Callout::make('This edition ranks teams by percentage')
                    ->description('Percentage-based overall scoring has no points to add up by day. The Standings page shows the overall scores.')
                    ->icon(Heroicon::OutlinedChartPie)
                    ->info(),
            ]);
        }

        return $schema->components([
            Select::make('day')
                ->label('Day')
                ->options(fn (): array => $this->dayOptions())
                ->native(false)
                ->selectablePlaceholder(false)
                ->live()
                ->visible(fn (): bool => $this->dayOptions() !== []),
            Callout::make(fn (): string => $this->statusHeading())
                ->description(fn (): string => $this->statusDescription())
                ->icon(fn (): BackedEnum => $this->status()->getIcon())
                ->status(fn (): string => match ($this->status()) {
                    DayStatus::Final => 'success',
                    DayStatus::Provisional => 'warning',
                    DayStatus::NoEvents => 'info',
                })
                ->visible(fn (): bool => $this->dayPoints()?->day !== null),
            Callout::make('Events without a schedule')
                ->description(fn (): string => implode(', ', $this->dayPoints()->unscheduledEvents ?? []).' have no round or session time, so their points count on no day. Add the time on the Rounds or Sessions screen.')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->warning()
                ->visible(fn (): bool => ($this->dayPoints()->unscheduledEvents ?? []) !== []),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->badge()
                    ->color(fn (mixed $record): string => is_array($record) && ($record['rank'] ?? null) === 1 ? 'success' : 'gray'),
                TextColumn::make('team')
                    ->label('Team')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['squad'] ?? null) ? $record['squad'] : ''),
                TextColumn::make('day_points')
                    ->label('Day points')
                    ->weight(FontWeight::Bold)
                    ->tooltip('Official points earned on this day, additions and deductions included'),
                TextColumn::make('running_total')
                    ->label('Running total')
                    ->tooltip('Official points from the first day up to the end of this day')
                    ->visibleFrom('md'),
                TextColumn::make('rank_change')
                    ->label('Change')
                    ->badge()
                    ->placeholder('-')
                    ->icon(fn (mixed $record): ?Heroicon => $this->changeIcon($record))
                    ->color(fn (mixed $record): string => $this->changeColor($record))
                    ->tooltip('Places gained or lost against the end of the previous day')
                    ->visibleFrom('md'),
                TextColumn::make('projected_day_points')
                    ->label('Projected day points')
                    ->placeholder('-')
                    ->color('warning')
                    ->tooltip('Includes results not approved yet, so it can still change')
                    ->visible($this->showsProjected())
                    ->visibleFrom('md'),
            ])
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No day points yet')
            ->emptyStateDescription('Day points appear once a scored event has a scheduled round and the standings are computed.');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->copyAction(),
            ExportTableAction::make()
                ->report(ReportKind::DayPoints)
                ->edition(fn (): ?int => $this->editionId)
                ->source(fn (ReportFormat $format): ExportReportData => $this->exportData($format))
                ->visible(fn (): bool => $this->hasRows() && ExportTableAction::allows(ReportKind::DayPoints)),
        ];
    }

    private function copyAction(): Action
    {
        return Action::make('copyForPosting')
            ->label('Copy for posting')
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->color('gray')
            ->visible(fn (): bool => $this->hasRows())
            ->modalHeading('Copy for posting')
            ->modalDescription('Plain text of the official day points for the social media post. Check the status line before posting.')
            ->modalIcon(Heroicon::OutlinedClipboardDocument)
            ->modalWidth('lg')
            ->fillForm(fn (): array => ['post' => $this->postText()])
            ->schema([
                Textarea::make('post')
                    ->label('Post text')
                    ->readOnly()
                    ->rows(10),
            ])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions([
                Action::make('copyPostText')
                    ->label('Copy text')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->alpineClickHandler(fn (): string => 'window.navigator.clipboard.writeText('.Js::from($this->postText()).').then(() => new FilamentNotification().title('.Js::from('Copied for posting').').success().send())'),
            ]);
    }

    private function exportData(ReportFormat $format): ExportReportData
    {
        $table = TableReport::data(livewire: $this, kind: ReportKind::DayPoints, format: $format, sourceEditionId: $this->editionId);
        $data = $this->dayPoints();

        return new ExportReportData(
            kind: $table->kind,
            format: $table->format,
            columns: $table->columns,
            rows: $table->rows,
            rowCount: $table->rowCount,
            filters: ['Day: '.($data?->dayLabel() ?? '')],
            subject: $data?->dayLabel(),
            notes: $data instanceof DayPointsData ? [DayPointsText::statusLine($data, DisplayTimezone::name())] : [],
            sourceEditionId: $table->sourceEditionId,
        );
    }

    private function postText(): string
    {
        $data = $this->dayPoints();

        return $data instanceof DayPointsData ? DayPointsText::forPosting($data, $this->editionName, DisplayTimezone::name()) : '';
    }

    private function dayPoints(): ?DayPointsData
    {
        if ($this->editionId === null) {
            return null;
        }

        return $this->loadedDayPoints ??= $this->dayPointsQuery->forEdition($this->editionId, $this->day);
    }

    private function hasRows(): bool
    {
        return ($this->dayPoints()->rows ?? []) !== [];
    }

    private function status(): DayStatus
    {
        return $this->dayPoints()->status ?? DayStatus::NoEvents;
    }

    /**
     * @return array<string, string>
     */
    private function dayOptions(): array
    {
        $options = [];

        foreach ($this->dayPoints()->days ?? [] as $option) {
            $options[$option->date] = $option->label;
        }

        return $options;
    }

    private function statusHeading(): string
    {
        $label = $this->dayPoints()?->dayLabel() ?? '';

        return match ($this->status()) {
            DayStatus::Final => $label.' is final',
            DayStatus::Provisional => $label.' is provisional',
            DayStatus::NoEvents => $label.' has no scored events',
        };
    }

    private function statusDescription(): string
    {
        $data = $this->dayPoints();

        if (! $data instanceof DayPointsData) {
            return '';
        }

        return match ($data->status) {
            DayStatus::Final => DayPointsText::statusLine($data, DisplayTimezone::name()).'. Every scored event of the day has an official final ranking and its last round has ended.',
            DayStatus::Provisional => 'Still open: '.implode(', ', $data->openEvents).'. The day turns final once each has an official final ranking and its last round has ended.',
            DayStatus::NoEvents => 'Only additions count on this day.',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        $records = [];

        foreach ($this->dayPoints()->rows ?? [] as $row) {
            $records[$row->teamId] = [
                'rank' => $row->rank,
                'team' => $row->teamCode,
                'squad' => $row->squadName,
                'day_points' => PointsText::fromTenths($row->dayTenths),
                'running_total' => PointsText::fromTenths($row->runningTenths),
                'rank_change' => $this->changeText($row),
                'change' => $row->rankChange(),
                'projected_day_points' => ! $this->showsProjected() || $row->projectedDayTenths === null ? null : PointsText::fromTenths($row->projectedDayTenths),
            ];
        }

        return $records;
    }

    private function changeText(DayPointsRowData $row): ?string
    {
        $change = $row->rankChange();

        if ($change === null) {
            return null;
        }

        return match (true) {
            $change > 0 => 'Up '.$change,
            $change < 0 => 'Down '.abs($change),
            default => 'Same',
        };
    }

    private function changeIcon(mixed $record): ?Heroicon
    {
        $change = is_array($record) ? ($record['change'] ?? null) : null;

        if (! is_int($change)) {
            return null;
        }

        return match (true) {
            $change > 0 => Heroicon::OutlinedArrowTrendingUp,
            $change < 0 => Heroicon::OutlinedArrowTrendingDown,
            default => Heroicon::OutlinedMinus,
        };
    }

    private function changeColor(mixed $record): string
    {
        $change = is_array($record) ? ($record['change'] ?? null) : null;

        if (! is_int($change) || $change === 0) {
            return 'gray';
        }

        return $change > 0 ? 'success' : 'danger';
    }

    protected function showsProjected(): bool
    {
        return true;
    }
}
