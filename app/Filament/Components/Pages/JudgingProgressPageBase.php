<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\JudgeBreakdownData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Enums\RoundStatus;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Reporting\Actions\ExportReportAction;
use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Actions\JudgeScoresAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\ScoreSheetReport;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

abstract class JudgingProgressPageBase extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Judging;

    protected static ?string $navigationLabel = 'Judging progress';

    protected static ?string $title = 'Judging progress';

    protected static ?string $slug = 'judging-progress';

    protected static ?int $navigationSort = 40;

    private ProgressBoard $board;

    public static function canAccess(): bool
    {
        return static::allows(JudgingSetup::class, 'viewAny');
    }

    public function boot(ProgressBoard $board): void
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

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->pageantSheetAction(), ExportTableAction::make()->report(ReportKind::JudgingProgress)];
    }

    /**
     * @return array<int, EventData> The pageants of the current edition with a judged segment this panel may print, keyed by event id
     */
    private function printablePageants(): array
    {
        $events = resolve(EventCatalog::class)->forCurrentEdition();
        $printable = array_unique(array_map(static fn (EventData $event): int => (int) $event->parentEventId, array_filter($events, fn (EventData $event): bool => $event->isSegment() && $this->printableSegmentRow($event->id) instanceof RoundProgressRow)));

        $pageants = [];

        foreach ($events as $event) {
            if ($event->isPageant && ! $event->isSegment() && in_array($event->id, $printable, true)) {
                $pageants[$event->id] = $event;
            }
        }

        return $pageants;
    }

    private function printableSegmentRow(int $eventId): ?RoundProgressRow
    {
        return array_find($this->board->rows(), fn (RoundProgressRow $row): bool => $row->eventId === $eventId && $this->showsScoresOf(['is_official' => $row->isOfficial]));
    }

    /**
     * @return list<array{name: string, weightHundredths: int, eventId: int, roundId: int}> The printable segments of the pageant in creation order
     */
    private function pageantSegments(int $pageantId): array
    {
        $segments = [];

        foreach (resolve(EventCatalog::class)->forCurrentEdition() as $event) {
            $row = $event->parentEventId === $pageantId ? $this->printableSegmentRow($event->id) : null;

            if ($row instanceof RoundProgressRow) {
                $segments[] = ['name' => $event->name, 'weightHundredths' => $event->segmentWeightHundredths ?? 0, 'eventId' => $event->id, 'roundId' => $row->roundId];
            }
        }

        usort($segments, static fn (array $left, array $right): int => $left['eventId'] <=> $right['eventId']);

        return $segments;
    }

    /**
     * @return array<string, string> Handle by handle of the judges seated in any printable segment of the pageant
     */
    private function pageantJudges(int $pageantId): array
    {
        $handles = [];

        foreach ($this->pageantSegments($pageantId) as $segment) {
            foreach ($this->board->activeJudges($segment['eventId']) as $handle) {
                $handles[$handle] = $handle;
            }
        }

        ksort($handles);

        return $handles;
    }

    private function pageantSheetAction(): Action
    {
        return Action::make('printPageantSheets')
            ->label('All segments, one judge')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->visible(fn (): bool => ExportTableAction::allows(ReportKind::ScoreSheet) && $this->printablePageants() !== [])
            ->modalHeading('Print every segment of a pageant for one judge')
            ->modalDescription('One PDF on US Letter with each segment, the scores and totals of the judge, the weighted final and a signature line. Every print is recorded in the audit log.')
            ->modalIcon(Heroicon::OutlinedPrinter)
            ->modalSubmitActionLabel('Download PDF')
            ->modalWidth('md')
            ->schema([
                Select::make('pageant')
                    ->label('Pageant')
                    ->options(fn (): array => array_map(static fn (EventData $event): string => $event->name, $this->printablePageants()))
                    ->live()
                    ->required()
                    ->native(false),
                Select::make('judge')
                    ->label('Judge')
                    ->options(fn (Get $get): array => $this->pageantJudges(FormValues::integer($get('pageant'))))
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data, ExportReportAction $export): ?BinaryFileResponse {
                $pageant = $this->printablePageants()[FormValues::integer($data['pageant'] ?? null)] ?? null;
                $handle = FormValues::text($data['judge'] ?? null);
                $segments = [];

                foreach ($pageant instanceof EventData ? $this->pageantSegments($pageant->id) : [] as $segment) {
                    $breakdown = $this->board->breakdown($segment['eventId'], $segment['roundId']);

                    if ($breakdown instanceof JudgeBreakdownData) {
                        $segments[] = ['name' => $segment['name'], 'weightHundredths' => $segment['weightHundredths'], 'breakdown' => $breakdown];
                    }
                }

                if (! $pageant instanceof EventData || $segments === [] || $handle === '') {
                    Notification::make()->warning()->title('Nothing to print yet')->body('Choose a pageant and a judge with a printable segment.')->send();

                    return null;
                }

                try {
                    return $export->execute(PanelActor::current(), ScoreSheetReport::pageant($pageant->name.' - '.$handle, $handle, $segments));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['round'] ?? null) ? $record['round'] : ''),
                TextColumn::make('method')
                    ->label('Method')
                    ->badge()
                    ->icon(fn (mixed $record): Heroicon => is_array($record) && ($record['method_is_set'] ?? false) === true ? Heroicon::OutlinedCalculator : Heroicon::OutlinedExclamationTriangle)
                    ->color(fn (mixed $record): string => is_array($record) && ($record['method_is_set'] ?? false) === true ? JudgeMethod::Average->getColor() : JudgeMethod::Unset->getColor())
                    ->tooltip("How the judges' scores are combined. Tabulation does not run until a method is set.")
                    ->visibleFrom('md'),
                TextColumn::make('progress')
                    ->label('Progress')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->iconColor('gray')
                    ->tooltip('Judges who locked their scores of this round'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => $this->statusOf($record)?->getIcon())
                    ->color(fn (mixed $record): string => $this->statusOf($record)?->getColor() ?? 'gray'),
            ])
            ->recordActions(RowActionGroup::wrap([$this->scoresAction(), $this->scoreSheetAction(), ...$this->extraRecordActions()]))
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('No judged rounds yet')
            ->emptyStateDescription('Judged events of the current edition and their judged rounds appear here.');
    }

    /**
     * @return array<int, Action>
     */
    protected function extraRecordActions(): array
    {
        return [];
    }

    protected static function allows(string $model, string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, $model);
    }

    protected function showsScoresOf(mixed $record): bool
    {
        return true;
    }

    protected function board(): ProgressBoard
    {
        return $this->board;
    }

    protected function eventIdOf(mixed $record): int
    {
        $eventId = is_array($record) ? ($record['event_id'] ?? null) : null;

        return is_int($eventId) ? $eventId : 0;
    }

    protected function statusOf(mixed $record): ?RoundStatus
    {
        $value = is_array($record) ? ($record['status_value'] ?? null) : null;

        return is_string($value) ? RoundStatus::tryFrom($value) : null;
    }

    protected function roundIdOf(mixed $record): int
    {
        $roundId = is_array($record) ? ($record['round_id'] ?? null) : null;

        return is_int($roundId) ? $roundId : 0;
    }

    protected function headingOf(mixed $record): string
    {
        return is_array($record) && is_string($record['event'] ?? null) && is_string($record['round'] ?? null)
            ? $record['event'].' - '.$record['round']
            : 'Round';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        $records = [];

        foreach ($this->board->rows() as $row) {
            $records[$row->roundId] = $this->record($row);
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(RoundProgressRow $row): array
    {
        return [
            'event_id' => $row->eventId,
            'round_id' => $row->roundId,
            'event' => $row->eventName,
            'round' => $row->roundName,
            'method' => $row->method->isImplemented() ? $row->method->getLabel() : 'Not set',
            'method_is_set' => $row->method->isImplemented(),
            'progress' => $row->progressText(),
            'status' => $row->statusText(),
            'status_value' => $row->status()->value,
            'is_official' => $row->isOfficial,
        ];
    }

    private function scoresAction(): Action
    {
        return JudgeScoresAction::make(
            fn (mixed $record): array => [$this->eventIdOf($record), $this->roundIdOf($record)],
            fn (mixed $record): string => $this->headingOf($record),
        )->visible(fn (mixed $record): bool => JudgeScoresAction::allows() && $this->showsScoresOf($record));
    }

    private function scoreSheetAction(): Action
    {
        return Action::make('printScoreSheet')
            ->label('Score sheet')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->visible(fn (mixed $record): bool => ExportTableAction::allows(ReportKind::ScoreSheet) && $this->showsScoresOf($record))
            ->modalHeading(fn (mixed $record): string => 'Print the score sheet: '.$this->headingOf($record))
            ->modalDescription('A PDF on US Letter, portrait, with a signature line and the full name of each judge. Every print is recorded in the audit log.')
            ->modalIcon(Heroicon::OutlinedPrinter)
            ->modalSubmitActionLabel('Download PDF')
            ->modalWidth('md')
            ->schema(fn (mixed $record): array => [
                Select::make('judge')
                    ->label('Judges')
                    ->options($this->scoreSheetJudges($record))
                    ->default(ScoreSheetReport::ALL_JUDGES)
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data, mixed $record, ExportReportAction $export): ?BinaryFileResponse {
                $breakdown = $this->board->breakdown($this->eventIdOf($record), $this->roundIdOf($record));

                if (! $breakdown instanceof JudgeBreakdownData || $breakdown->judges === [] || $breakdown->entries === []) {
                    Notification::make()->warning()->title('Nothing to print yet')->body('This round has no judges or no entries.')->send();

                    return null;
                }

                try {
                    return $export->execute(PanelActor::current(), ScoreSheetReport::data($breakdown, $this->headingOf($record), is_int($data['judge'] ?? null) || is_string($data['judge'] ?? null) ? (string) $data['judge'] : ScoreSheetReport::ALL_JUDGES));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }
            });
    }

    /**
     * @return array<int|string, string>
     */
    private function scoreSheetJudges(mixed $record): array
    {
        $breakdown = $this->board->breakdown($this->eventIdOf($record), $this->roundIdOf($record));

        return $breakdown instanceof JudgeBreakdownData ? ScoreSheetReport::judgeOptions($breakdown) : [ScoreSheetReport::ALL_JUDGES => 'All judges (consolidated)'];
    }
}
