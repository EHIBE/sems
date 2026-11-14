<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Judging\DTOs\JudgeSheetData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\ConsolidationBoard;
use App\Shared\Authorization\Actor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use UnitEnum;

final class ConsolidationPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Consolidation board';

    protected static ?string $title = 'Consolidation board';

    protected static ?string $slug = 'consolidation';

    protected static ?int $navigationSort = 0;

    public string $activeTab = 'official';

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    private ConsolidationBoard $board;

    private ProgressBoard $judging;

    /**
     * @var array{teams: array<int, string>, rows: array<string, array<string, mixed>>}|null
     */
    private ?array $loaded = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', StandingSnapshot::class);
    }

    public function boot(ConsolidationBoard $board, ProgressBoard $judging): void
    {
        $this->board = $board;
        $this->judging = $judging;
        $this->loaded = null;
    }

    public function mount(CurrentEdition $currentEdition): void
    {
        abort_unless(self::canAccess(), 403);

        $edition = $currentEdition->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';
    }

    public function updatedActiveTab(): void
    {
        $this->loaded = null;
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName.". Every scored event, its status, each team's place and points, the category totals and the overall standing in one table.";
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

        return $schema->components([
            Tabs::make('Board view')
                ->livewireProperty('activeTab')
                ->tabs([
                    StandingView::Official->value => Tab::make('Official')->icon(Heroicon::OutlinedCheckBadge),
                    StandingView::Projected->value => Tab::make('Projected')->icon(Heroicon::OutlinedChartBar),
                ]),
            Callout::make(fn (): string => $this->selectedView() === StandingView::Projected ? 'Includes unverified results' : 'Approved and locked results only')
                ->description(fn (): string => $this->selectedView() === StandingView::Projected
                    ? 'Projected places add results that are submitted or under review, so they can still change.'
                    : 'A place shows once its final ranking is approved. Missing judge scores are never counted as zero: the round stays open until every judge locks.')
                ->icon(fn (): Heroicon => $this->selectedView() === StandingView::Projected ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckBadge)
                ->status(fn (): string => $this->selectedView() === StandingView::Projected ? 'warning' : 'info'),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ExportTableAction::make()
                ->report(ReportKind::ConsolidationBoard)
                ->projected(fn (): bool => $this->selectedView() === StandingView::Projected)
                ->edition(fn (): ?int => $this->editionId)
                ->visible(fn (): bool => $this->editionId !== null && ExportTableAction::allows(ReportKind::ConsolidationBoard)),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->data()['rows'])
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(fn (mixed $record): FontWeight => $this->isEvent($record) ? FontWeight::Medium : FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && $this->isEvent($record) && is_string($record['category'] ?? null) ? $record['category'] : ''),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(fn (mixed $record): bool => $this->isEvent($record))
                    ->color(fn (mixed $record): string => $this->statusColor($record))
                    ->wrap(),
                ...$this->teamColumns(),
            ])
            ->recordActions([$this->judgeTotalsAction()])
            ->paginated(false)
            ->striped()
            ->poll('10s')
            ->emptyStateIcon(Heroicon::OutlinedTableCells)
            ->emptyStateHeading('No scored events yet')
            ->emptyStateDescription('Scored events of the current edition appear here with their status and the place and points of each team.');
    }

    /**
     * @return list<TextColumn>
     */
    private function teamColumns(): array
    {
        $columns = [];

        foreach ($this->data()['teams'] as $teamId => $code) {
            $columns[] = TextColumn::make('team_'.$teamId)
                ->label($code)
                ->weight(fn (mixed $record): FontWeight => $this->isEvent($record) ? FontWeight::Normal : FontWeight::Bold)
                ->alignCenter();
        }

        return $columns;
    }

    private function judgeTotalsAction(): Action
    {
        return Action::make('judgeTotals')
            ->label('Judge totals')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (mixed $record): bool => is_array($record) && ($record['is_judged'] ?? false) === true && $this->allowsJudgeScores())
            ->modalHeading(fn (mixed $record): string => 'Judge totals: '.(is_array($record) && is_string($record['event'] ?? null) ? $record['event'] : 'Event'))
            ->modalDescription('Each judge by handle, with the scores and the total of every entry. A missing score is shown as missing and is never counted as zero.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema(fn (mixed $record): array => $this->judgeTotals($record));
    }

    /**
     * @return array<int, Section|Text>
     */
    private function judgeTotals(mixed $record): array
    {
        $components = [];

        foreach ($this->judgedRoundsOf($record) as $round) {
            $sheets = $this->judging->sheets($round->eventId, $round->roundId);

            $components[] = Section::make($round->roundName.': '.$round->progressText())
                ->schema($sheets === []
                    ? [Text::make('No judges are assigned to this event yet.')]
                    : array_map(
                        static fn (JudgeSheetData $sheet): Section => Section::make($sheet->handle.' - '.$sheet->statusText)
                            ->schema([UnorderedList::make($sheet->lines)->columns(1)])
                            ->compact(),
                        $sheets,
                    ));
        }

        return $components;
    }

    /**
     * @return list<RoundProgressRow>
     */
    private function judgedRoundsOf(mixed $record): array
    {
        $eventId = is_array($record) ? ($record['event_id'] ?? null) : null;

        if (! is_int($eventId)) {
            return [];
        }

        return array_values(array_filter($this->judging->rows(), static fn (RoundProgressRow $row): bool => $row->eventId === $eventId));
    }

    private function allowsJudgeScores(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', JudgeScore::class);
    }

    private function isEvent(mixed $record): bool
    {
        return is_array($record) && ($record['kind'] ?? null) === ConsolidationBoard::KIND_EVENT;
    }

    private function statusColor(mixed $record): string
    {
        return is_array($record) && is_string($record['tone'] ?? null) ? $record['tone'] : 'gray';
    }

    private function selectedView(): StandingView
    {
        return $this->activeTab === StandingView::Projected->value ? StandingView::Projected : StandingView::Official;
    }

    /**
     * @return array{teams: array<int, string>, rows: array<string, array<string, mixed>>}
     */
    private function data(): array
    {
        if ($this->editionId === null) {
            return ['teams' => [], 'rows' => []];
        }

        return $this->loaded ??= $this->board->of($this->editionId, $this->selectedView());
    }
}
