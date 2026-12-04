<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Judging\DTOs\JudgeSheetData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Enums\RoundStatus;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Infolists\FactList;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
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
            ->recordActions(RowActionGroup::wrap([$this->scoresAction(), ...$this->extraRecordActions()]))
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
        return Action::make('viewScores')
            ->label('Judge scores')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (mixed $record): bool => static::allows(JudgeScore::class, 'viewAny') && $this->showsScoresOf($record))
            ->modalHeading(fn (mixed $record): string => 'Scores: '.$this->headingOf($record))
            ->modalDescription('Scores are labelled by judge handle.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema(fn (mixed $record): array => $this->sheetComponents($this->eventIdOf($record), $this->roundIdOf($record)));
    }

    /**
     * @return array<int, Section|Text>
     */
    private function sheetComponents(int $eventId, int $roundId): array
    {
        $sheets = $this->board->sheets($eventId, $roundId);

        if ($sheets === []) {
            return [Text::make('No judges are assigned to this event yet.')];
        }

        return array_map(
            static fn (JudgeSheetData $sheet): Section => Section::make($sheet->handle.' - '.$sheet->statusText)
                ->schema([FactList::entry($sheet->lines, '-')])
                ->collapsible(),
            $sheets,
        );
    }
}
