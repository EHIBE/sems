<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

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
        return [ExportTableAction::make()->report(ReportKind::JudgingProgress)];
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
