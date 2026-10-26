<?php

declare(strict_types=1);

namespace App\Features\Judging\Filament\Coa\Widgets;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Filament\Coa\Pages\JudgingProgressPage;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\ProgressBoard;
use App\Shared\Authorization\Actor;
use App\Shared\Filament\EditionLabel;
use Filament\Facades\Filament;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

final class JudgedEventsAwaitingLockWidget extends TableWidget
{
    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('unlock', JudgingSetup::class);
    }

    public function table(Table $table): Table
    {
        $rehearsal = $this->isRehearsal();

        return $table
            ->heading(EditionLabel::heading('Judged rounds awaiting tabulation', $rehearsal))
            ->description('Every judge locked these rounds and no result is tabulated yet. Select one to open judging progress.')
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => $this->text($record, 'round')),
                TextColumn::make('locked')
                    ->label('Judges locked')
                    ->badge()
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->tooltip('Locked judges of the judges assigned to the event'),
            ])
            ->recordUrl(fn (): ?string => self::canView() ? JudgingProgressPage::getUrl() : null)
            ->emptyState(static fn (Table $table): View => view('filament.widgets.table-empty-state', [
                'icon' => $table->getEmptyStateIcon(),
                'heading' => $table->getEmptyStateHeading(),
                'description' => $table->getEmptyStateDescription(),
            ]))
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('No judged round is waiting')
            ->emptyStateDescription('Rounds appear here once every judge locked the scores and the result is not tabulated yet.');
    }

    private function isRehearsal(): bool
    {
        return array_any(
            resolve(EventCatalog::class)->forCurrentEdition(),
            static fn (EventData $event): bool => $event->editionIsRehearsal,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        if (! self::canView()) {
            return [];
        }

        $records = [];

        foreach (resolve(ProgressBoard::class)->rows() as $row) {
            if ($row->isAwaitingTabulation()) {
                $records[$row->roundId] = $this->record($row);
            }
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(RoundProgressRow $row): array
    {
        return [
            'event' => $row->eventName,
            'round' => $row->roundName,
            'locked' => $row->lockedJudges.' of '.$row->activeJudges,
        ];
    }

    private function text(mixed $record, string $key): string
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_string($value) ? $value : '';
    }
}
