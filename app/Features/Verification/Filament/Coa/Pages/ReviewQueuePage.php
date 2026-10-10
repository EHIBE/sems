<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Coa\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Filament\Support\ActionFeedback;
use App\Features\Verification\Filament\Support\DisplayTimezone;
use App\Features\Verification\Filament\Support\PanelAccess;
use App\Features\Verification\Filament\Support\PanelActor;
use App\Features\Verification\Filament\Support\QueueFilters;
use App\Features\Verification\Filament\Support\StateColors;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

final class ReviewQueuePage extends Page implements HasTable
{
    use InteractsWithTable;

    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?string $navigationLabel = 'Verification queue';

    protected static ?string $title = 'Verification queue';

    protected static ?string $slug = 'queue';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return PanelAccess::allows('review');
    }

    public static function getNavigationBadge(): ?string
    {
        $oldest = self::oldestWaiting();

        return $oldest instanceof ReviewQueueRowData ? count(resolve(ReviewQueue::class)->rows(new ReviewQueueFilter)).' / '.$oldest->ageMinutes.' min' : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        $oldest = self::oldestWaiting();

        return $oldest instanceof ReviewQueueRowData ? $oldest->ageBand : 'gray';
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        if (resolve(CurrentEdition::class)->resolve() === null) {
            return $schema->components([
                Callout::make('There is no active or selected edition')
                    ->description('Create and activate an edition first.')
                    ->warning(),
            ]);
        }

        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->page($filters, $page, $recordsPerPage))
            ->columns([
                TextColumn::make('age')
                    ->label('Waiting')
                    ->badge()
                    ->color(fn (mixed $record): string => $this->text($record, 'age_band', 'gray')),
                TextColumn::make('event')->label('Event')->weight(FontWeight::Bold),
                TextColumn::make('category')->label('Category'),
                TextColumn::make('scope')->label('Result'),
                TextColumn::make('version')->label('Version'),
                TextColumn::make('state')
                    ->label('State')
                    ->badge()
                    ->color(fn (mixed $record): string => $this->text($record, 'state_color', 'gray')),
                TextColumn::make('volunteer')->label('Entered by'),
                TextColumn::make('claimed_by')->label('Reviewing'),
                TextColumn::make('photos')->label('Photos'),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => resolve(ReviewQueue::class)->categoryOptions()),
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->options(fn (): array => resolve(ReviewQueue::class)->eventOptions())
                    ->searchable(),
                SelectFilter::make('state')
                    ->label('State')
                    ->options([
                        VersionState::Submitted->value => VersionState::Submitted->label(),
                        VersionState::UnderReview->value => VersionState::UnderReview->label(),
                    ]),
                SelectFilter::make('volunteer_id')
                    ->label('Volunteer')
                    ->options(fn (): array => resolve(ReviewQueue::class)->volunteerOptions())
                    ->searchable(),
            ])
            ->recordActions([$this->openAction(), $this->reviewAction()])
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->poll('15s')
            ->emptyStateHeading('Nothing is waiting for review')
            ->emptyStateDescription('Results appear here, oldest first, as soon as a volunteer submits them.');
    }

    private static function oldestWaiting(): ?ReviewQueueRowData
    {
        if (! self::canAccess()) {
            return null;
        }

        return resolve(ReviewQueue::class)->rows(new ReviewQueueFilter)[0] ?? null;
    }

    /**
     * @param  array<mixed, mixed>|null  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function page(?array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator
    {
        $rows = resolve(ReviewQueue::class)->rows(QueueFilters::from($filters));
        $perPage = max(1, min(is_numeric($recordsPerPage) ? (int) $recordsPerPage : self::DEFAULT_PER_PAGE, self::MAX_PER_PAGE));
        $current = max(1, is_numeric($page) ? (int) $page : 1);
        $records = [];

        foreach (array_slice($rows, ($current - 1) * $perPage, $perPage) as $row) {
            $records[$row->versionId] = $this->record($row);
        }

        return new LengthAwarePaginator($records, count($rows), $perPage, $current);
    }

    /**
     * @return array<string, mixed>
     */
    private function record(ReviewQueueRowData $row): array
    {
        return [
            'version_id' => $row->versionId,
            'version_number' => $row->versionNumber,
            'state_value' => $row->state->value,
            'state_color' => StateColors::version($row->state),
            'age' => $row->ageMinutes.' min',
            'age_band' => $row->ageBand,
            'event' => $row->eventName,
            'category' => $row->categoryName,
            'scope' => $row->scopeLabel,
            'version' => 'v'.$row->versionNumber,
            'state' => $row->state->label(),
            'volunteer' => $row->volunteerName,
            'claimed_by' => $row->claimedByName === null ? '-' : $row->claimedByName.' until '.DisplayTimezone::format($row->claimExpiresAt, 'H:i'),
            'photos' => $row->photosReceived.' of '.$row->photosExpected,
        ];
    }

    private function openAction(): Action
    {
        return Action::make('open')
            ->label('Open')
            ->icon(Heroicon::OutlinedPlay)
            ->visible(fn (): bool => PanelAccess::allows('open'))
            ->action(function (mixed $record, OpenResultAction $open): void {
                $versionId = $this->number($record, 'version_id');
                $versionNumber = $this->number($record, 'version_number');

                if ($versionId === null || $versionNumber === null) {
                    abort(404);
                }

                try {
                    $open->execute(PanelActor::current(), new OpenResultData($versionId, $versionNumber));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->redirect(ReviewPage::getUrl(['version' => $versionId]));
            });
    }

    private function reviewAction(): Action
    {
        return Action::make('review')
            ->label('Review')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->url(function (mixed $record): ?string {
                $versionId = $this->number($record, 'version_id');

                return $versionId === null ? null : ReviewPage::getUrl(['version' => $versionId]);
            });
    }

    private function text(mixed $record, string $key, string $fallback): string
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_string($value) ? $value : $fallback;
    }

    private function number(mixed $record, string $key): ?int
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_numeric($value) ? (int) $value : null;
    }
}
