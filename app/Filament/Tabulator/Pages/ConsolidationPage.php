<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Judging\DTOs\JudgeSheetData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Standings\Actions\AssignAwardWinnerAction;
use App\Features\Standings\Actions\RemoveAwardWinnerAction;
use App\Features\Standings\Actions\RemoveDeductionAction;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\TallyPreview;
use App\Filament\Components\Actions\DeliberationActions;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Infolists\FactList;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\ConsolidationBoard;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Filament\Components\Support\ResultSheetReport;
use App\Filament\Tabulator\Resources\DeductionReports\DeductionReportResource;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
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

    public bool $appliesDeductions = true;

    public bool $appliesAdditions = true;

    private ConsolidationBoard $board;

    private TallyPreview $preview;

    private ?int $pendingReportsLoaded = null;

    private ProgressBoard $judging;

    private DeliberationPanel $deliberationPanel;

    private ?DeliberationData $deliberationLoaded = null;

    /**
     * @var array{teams: array<int, string>, rows: array<string, array<string, mixed>>}|null
     */
    private ?array $loaded = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', StandingSnapshot::class);
    }

    public function boot(ConsolidationBoard $board, ProgressBoard $judging, DeliberationPanel $deliberationPanel, TallyPreview $preview): void
    {
        $this->board = $board;
        $this->preview = $preview;
        $this->judging = $judging;
        $this->deliberationPanel = $deliberationPanel;
        $this->loaded = null;
        $this->deliberationLoaded = null;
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

    public function updatedAppliesDeductions(): void
    {
        $this->loaded = null;
    }

    public function updatedAppliesAdditions(): void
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
            Callout::make(fn (): string => 'Final deliberation: '.$this->deliberation()->status->getLabel())
                ->key('deliberation')
                ->description(fn (): string => $this->deliberationText())
                ->icon(fn (): BackedEnum => $this->deliberation()->status->getIcon())
                ->color(fn (): string => $this->deliberation()->status->getColor()),
            Callout::make(fn (): string => $this->selectedView() === StandingView::Projected ? 'Includes unverified results' : 'Approved and locked results only')
                ->description(fn (): string => $this->selectedView() === StandingView::Projected
                    ? 'Projected places add results that are submitted or under review, so they can still change.'
                    : 'A place shows once its final ranking is approved. Missing judge scores are never counted as zero: the round stays open until every judge locks.')
                ->icon(fn (): Heroicon => $this->selectedView() === StandingView::Projected ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckBadge)
                ->status(fn (): string => $this->selectedView() === StandingView::Projected ? 'warning' : 'info'),
            Section::make('Tally view')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->compact()
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Toggle::make('appliesDeductions')
                        ->label('Apply deductions')
                        ->helperText('Approved deductions, as this view counts them.')
                        ->onIcon(Heroicon::OutlinedMinusCircle)
                        ->live(),
                    Toggle::make('appliesAdditions')
                        ->label('Apply additions')
                        ->helperText('Bonus points, cleanliness and award points.')
                        ->onIcon(Heroicon::OutlinedPlusCircle)
                        ->live(),
                    Callout::make(fn (): string => $this->tallyTitle())
                        ->key('tally')
                        ->description(fn (): string => $this->tallyText())
                        ->icon(fn (): Heroicon => $this->isPreview() ? Heroicon::OutlinedEye : Heroicon::OutlinedCheckBadge)
                        ->status(fn (): string => $this->isPreview() ? 'warning' : 'info')
                        ->columnSpanFull(),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeliberationActions::start(fn (): ?int => $this->editionId, $this->forgetDeliberation(...)),
            $this->deductionReportsAction(),
            $this->removeDeductionAction(),
            $this->viewDeductionsAction(),
            $this->assignAwardWinnerAction(),
            $this->removeAwardWinnerAction(),
            $this->viewAwardsAction(),
            DeliberationActions::finalize(fn (): ?int => $this->editionId, $this->forgetDeliberation(...)),
            ExportTableAction::make()
                ->report(ReportKind::ConsolidationBoard)
                ->projected(fn (): bool => $this->selectedView() === StandingView::Projected)
                ->edition(fn (): ?int => $this->editionId)
                ->visible(fn (): bool => $this->editionId !== null && ExportTableAction::allows(ReportKind::ConsolidationBoard)),
        ];
    }

    private function deductionReportsAction(): Action
    {
        return Action::make('deductionReports')
            ->label('Deduction reports')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color(fn (): string => $this->pendingReports() > 0 ? 'warning' : 'gray')
            ->badge(fn (): ?int => $this->pendingReports() > 0 ? $this->pendingReports() : null)
            ->badgeColor('warning')
            ->tooltip('SSG files deductions as reports. Approve or reject each one; only approved reports are deducted.')
            ->url(fn (): string => DeductionReportResource::getUrl('index'))
            ->visible(fn (): bool => $this->editionId !== null && DeductionReportResource::canAccess());
    }

    private function pendingReports(): int
    {
        return $this->pendingReportsLoaded ??= DeductionReport::query()
            ->where('edition_id', $this->editionId ?? 0)
            ->where('status', DeductionReportStatus::Pending)
            ->count();
    }

    private function removeDeductionAction(): Action
    {
        return Action::make('removeDeduction')
            ->label('Remove deduction')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (): bool => $this->canChangeDeductions() && $this->deliberation()->hasDeductions())
            ->modalHeading('Remove a deduction')
            ->modalDescription('The deduction stops counting. It stays on record with who removed it, when and why.')
            ->modalSubmitActionLabel('Remove deduction')
            ->schema(fn (): array => [
                Select::make('deduction_id')
                    ->label('Deduction')
                    ->options(fn (): array => $this->deliberationPanel->options($this->deliberation()))
                    ->required()
                    ->native(false),
                Textarea::make('reason')
                    ->label('Why it is removed')
                    ->required()
                    ->minLength(DeductionData::MINIMUM_REASON_LENGTH)
                    ->maxLength(DeductionData::MAXIMUM_REASON_LENGTH)
                    ->rows(3),
            ])
            ->action(function (array $data, RemoveDeductionAction $remove): void {
                abort_if($this->editionId === null, 404);

                try {
                    $remove->execute(PanelActor::current(), $this->editionId, FormValues::integer($data['deduction_id'] ?? null), FormValues::text($data['reason'] ?? null));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->forgetDeliberation();

                Notification::make()->success()->title('Deduction removed')->send();
            });
    }

    private function viewDeductionsAction(): Action
    {
        return Action::make('viewDeductions')
            ->label('Deductions')
            ->icon(Heroicon::OutlinedListBullet)
            ->color('gray')
            ->badge(fn (): int => count($this->deliberation()->deductions))
            ->visible(fn (): bool => $this->editionId !== null && $this->deliberation()->status !== DeliberationStatus::NotStarted)
            ->modalHeading('Active deductions')
            ->modalDescription('Each active deduction with its team, event, points and reason. Removed deductions stay in the audit log.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema(fn (): array => [
                FactList::section(
                    'Active deductions',
                    Heroicon::OutlinedMinusCircle,
                    $this->deliberation()->hasDeductions() ? $this->deliberationPanel->lines($this->deliberation()) : [],
                    'No deduction is recorded.',
                ),
            ]);
    }

    private function assignAwardWinnerAction(): Action
    {
        return Action::make('assignAwardWinner')
            ->label('Assign award winner')
            ->icon(Heroicon::OutlinedTrophy)
            ->color('success')
            ->visible(fn (): bool => $this->canChangeAwardWinners() && $this->deliberationPanel->awardChoices($this->editionId ?? 0, withoutWinnerOnly: true) !== [])
            ->modalHeading('Assign an award winner')
            ->modalDescription('The award points go to the team total and the overall order only. Event points, places, medals and tie decisions stay as they are.')
            ->modalSubmitActionLabel('Assign winner')
            ->schema(fn (): array => [
                Select::make('award_id')
                    ->label('Award')
                    ->options(fn (): array => $this->deliberationPanel->awardChoices($this->editionId ?? 0, withoutWinnerOnly: true))
                    ->required()
                    ->live()
                    ->native(false),
                Select::make('place')
                    ->label('Place')
                    ->options(fn (Get $get): array => $this->deliberationPanel->placeChoices($this->editionId ?? 0, $get('award_id')))
                    ->default(1)
                    ->helperText('A Best in award suggests its places on the Pageant monitor. Confirm each place here.')
                    ->visible(fn (Get $get): bool => count($this->deliberationPanel->placeChoices($this->editionId ?? 0, $get('award_id'))) > 1 || ! array_key_exists(1, $this->deliberationPanel->placeChoices($this->editionId ?? 0, $get('award_id'))))
                    ->required()
                    ->native(false),
                Select::make('team_id')
                    ->label('Team')
                    ->helperText('Teams with a place in the official result of the award event.')
                    ->options(fn (Get $get): array => $this->deliberationPanel->eligibleTeams($this->editionId ?? 0, $get('award_id')))
                    ->required()
                    ->native(false),
                ToggleButtons::make('winner_kind')
                    ->label('Winner')
                    ->options(['team' => 'The team', 'individual' => 'One person', 'individuals' => 'Several people'])
                    ->default('individual')
                    ->inline()
                    ->live()
                    ->required(),
                TextInput::make('winner_name')
                    ->label('Winner name')
                    ->helperText('Shown on the public page after release.')
                    ->visible(fn (Get $get): bool => $get('winner_kind') === 'individual')
                    ->required()
                    ->minLength(AwardWinnerData::MINIMUM_NAME_LENGTH)
                    ->maxLength(AwardWinnerData::MAXIMUM_NAME_LENGTH),
                TagsInput::make('winner_names')
                    ->label('Winner names')
                    ->helperText('Press Enter after each name. Shown on the public page after release.')
                    ->visible(fn (Get $get): bool => $get('winner_kind') === 'individuals')
                    ->required()
                    ->rules(['array', 'min:2', 'max:'.AwardWinnerData::MAXIMUM_NAMES])
                    ->nestedRecursiveRules(['min:'.AwardWinnerData::MINIMUM_NAME_LENGTH, 'max:'.AwardWinnerData::MAXIMUM_NAME_LENGTH]),
            ])
            ->action(function (array $data, AssignAwardWinnerAction $assign): void {
                abort_if($this->editionId === null, 404);

                try {
                    $assign->execute(PanelActor::current(), new AwardWinnerData(
                        $this->editionId,
                        FormValues::integer($data['award_id'] ?? null),
                        FormValues::integer($data['team_id'] ?? null),
                        $this->winnerNames($data),
                        max(1, FormValues::integer($data['place'] ?? 1)),
                    ));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->forgetDeliberation();

                Notification::make()->success()->title('Award winner assigned')->send();
            });
    }

    /**
     * @param  array<mixed, mixed>  $data
     * @return list<string>
     */
    private function winnerNames(array $data): array
    {
        return match ($data['winner_kind'] ?? null) {
            'team' => [],
            'individuals' => array_values(array_map(FormValues::text(...), is_array($data['winner_names'] ?? null) ? $data['winner_names'] : [])),
            default => [FormValues::text($data['winner_name'] ?? null)],
        };
    }

    private function removeAwardWinnerAction(): Action
    {
        return Action::make('removeAwardWinner')
            ->label('Remove award winner')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (): bool => $this->canChangeAwardWinners() && $this->deliberationPanel->winnerChoices($this->editionId ?? 0) !== [])
            ->modalHeading('Remove an award winner')
            ->modalDescription('The winner and its points stop counting. Both stay on record with who removed them, when and why. Assign the award again afterwards.')
            ->modalSubmitActionLabel('Remove winner')
            ->schema(fn (): array => [
                Select::make('winner_id')
                    ->label('Award winner')
                    ->options(fn (): array => $this->deliberationPanel->winnerChoices($this->editionId ?? 0))
                    ->required()
                    ->native(false),
                Textarea::make('reason')
                    ->label('Why it is removed')
                    ->required()
                    ->minLength(AdditionData::MINIMUM_REASON_LENGTH)
                    ->maxLength(AdditionData::MAXIMUM_REASON_LENGTH)
                    ->rows(3),
            ])
            ->action(function (array $data, RemoveAwardWinnerAction $remove): void {
                abort_if($this->editionId === null, 404);

                try {
                    $remove->execute(PanelActor::current(), $this->editionId, FormValues::integer($data['winner_id'] ?? null), FormValues::text($data['reason'] ?? null));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->forgetDeliberation();

                Notification::make()->success()->title('Award winner removed')->send();
            });
    }

    private function viewAwardsAction(): Action
    {
        return Action::make('viewAwards')
            ->label('Award winners')
            ->icon(Heroicon::OutlinedTrophy)
            ->color('gray')
            ->badge(fn (): int => count($this->deliberationPanel->winnerChoices($this->editionId ?? 0)))
            ->visible(fn (): bool => $this->editionId !== null && DeliberationPanel::allowsAwardWinners() && $this->deliberation()->status !== DeliberationStatus::NotStarted)
            ->modalHeading('Award winners')
            ->modalDescription('Every award SSG set up for this edition, with its event, points and winner. Removed winners stay in the audit log.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema(fn (): array => [$this->awardList()]);
    }

    private function awardList(): Section
    {
        return FactList::section('Awards', Heroicon::OutlinedTrophy, $this->deliberationPanel->awardLines($this->editionId ?? 0), 'No award is set up for this edition.');
    }

    private function canChangeAwardWinners(): bool
    {
        return $this->editionId !== null && DeliberationPanel::allowsAwardWinners() && $this->deliberation()->isDeliberating();
    }

    private function canChangeDeductions(): bool
    {
        return $this->editionId !== null && DeliberationPanel::allows() && $this->deliberation()->status->canChangeDeductions();
    }

    private function deliberation(): DeliberationData
    {
        return $this->deliberationLoaded ??= $this->deliberationPanel->of($this->editionId ?? 0);
    }

    private function deliberationText(): string
    {
        $deliberation = $this->deliberation();
        $summary = $this->deliberationPanel->summary($deliberation);

        if (! $deliberation->isDeliberating()) {
            return $summary;
        }

        if ($this->selectedView() === StandingView::Projected) {
            return DeliberationPanel::PROJECTED_BAND.'. '.$summary;
        }

        $count = count($deliberation->deductions);

        return $count.($count === 1 ? ' deduction is' : ' deductions are').' pending, not yet official. '.$summary;
    }

    private function forgetDeliberation(): void
    {
        $this->deliberationLoaded = null;
        $this->loaded = null;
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
            ->recordActions(RowActionGroup::wrap([$this->judgeTotalsAction(), $this->printResultSheetAction()]))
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

    private function printResultSheetAction(): ExportTableAction
    {
        return ExportTableAction::make('printResultSheet')
            ->report(ReportKind::ResultSheet)
            ->label('Result sheet')
            ->visible(fn (mixed $record): bool => ExportTableAction::allows(ReportKind::ResultSheet) && is_array($record) && is_int($record['version_id'] ?? null))
            ->source(fn (mixed $record, ReportFormat $format): ExportReportData => ResultSheetReport::data(is_array($record) && is_int($record['version_id'] ?? null) ? $record['version_id'] : 0, $format));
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
                            ->schema([FactList::entry($sheet->lines, '-')])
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

        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $preview = $this->isPreview() ? $this->preview->of($this->editionId, $this->selectedView(), $this->appliesDeductions, $this->appliesAdditions) : null;

        return $this->loaded = $this->board->of($this->editionId, $this->selectedView(), $preview);
    }

    private function isPreview(): bool
    {
        return ! $this->appliesDeductions || ! $this->appliesAdditions;
    }

    private function tallyTitle(): string
    {
        $left = array_keys(array_filter(['deductions' => ! $this->appliesDeductions, 'additions' => ! $this->appliesAdditions]));

        return $left === [] ? 'Tally with deductions and additions' : 'Preview: tally without '.implode(' and ', $left);
    }

    private function tallyText(): string
    {
        if ($this->isPreview()) {
            return 'Computed on this screen only to compare. Nothing is saved, published or sent, and the export keeps the stored standings.';
        }

        if ($this->selectedView() === StandingView::Official && $this->deliberation()->isDeliberating()) {
            return 'The stored standings of this view. Official points apply deductions only after COA finalizes; the Projected tab shows them now.';
        }

        return 'The stored standings of this view. Switch a toggle off to see the tally without deductions, without additions, or without both.';
    }
}
