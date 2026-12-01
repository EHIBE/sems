<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Support\PublicationStatus;
use App\Features\Verification\Actions\LockEventAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\DTOs\LifecycleRowData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Enums\LifecycleStage;
use App\Features\Verification\Models\Queries\EventLifecycle;
use App\Features\Verification\Support\ReasonRule;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Filters\QueueFilters;
use App\Filament\Components\Labels\StateColors;
use App\Filament\Components\Notification\VerificationActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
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
use UnitEnum;

final class EventLifecyclePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Verification;

    protected static ?string $navigationLabel = 'Event lifecycle';

    protected static ?string $title = 'Event lifecycle';

    protected static ?string $slug = 'event-lifecycle';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return PanelAccess::allows('review');
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function getSubheading(): string
    {
        return 'Every event of the edition and how far its result has come. Lock an approved result or reopen it from here.';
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
            ->records(fn (?array $filters, int|string $page, int|string $recordsPerPage, ?string $search): LengthAwarePaginator => $this->page($filters, $page, $recordsPerPage, $search))
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => $this->text($record, 'category', ''))
                    ->searchable(),
                TextColumn::make('stage')
                    ->label('Stage')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => $this->stageOf($record)?->getIcon())
                    ->color(fn (mixed $record): string => $this->text($record, 'stage_color', 'gray'))
                    ->tooltip('Where the result of this event stands, from scheduled to locked'),
                TextColumn::make('release')
                    ->label('Public release')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->iconColor('gray')
                    ->tooltip('When the approved result becomes visible on the public page (Asia/Manila)')
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('published')
                    ->label('Published')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->iconColor('gray')
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('locked')
                    ->label('Locked')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->iconColor('gray')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => resolve(EventLifecycle::class)->categoryOptions()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    $this->reviewAction(),
                    $this->lockAction(),
                    $this->reopenAction(),
                ]),
            ])
            ->defaultPaginationPageOption(EventLifecycle::DEFAULT_PER_PAGE)
            ->paginationPageOptions([EventLifecycle::DEFAULT_PER_PAGE, 50, EventLifecycle::MAX_PER_PAGE])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No events in this edition')
            ->emptyStateDescription(BrandingLabel::organizer().' sets the events up before results can come in.');
    }

    /**
     * @param  array<mixed, mixed>|null  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function page(?array $filters, int|string $page, int|string $recordsPerPage, ?string $search): LengthAwarePaginator
    {
        $paginator = resolve(EventLifecycle::class)->page(
            QueueFilters::integer($filters ?? [], 'category_id'),
            $search,
            is_numeric($page) ? (int) $page : 1,
            is_numeric($recordsPerPage) ? (int) $recordsPerPage : EventLifecycle::DEFAULT_PER_PAGE,
        );

        $records = [];

        foreach ($paginator->items() as $row) {
            $records[$row->eventId] = $this->record($row);
        }

        return new LengthAwarePaginator($records, $paginator->total(), $paginator->perPage(), $paginator->currentPage());
    }

    /**
     * @return array<string, mixed>
     */
    private function record(LifecycleRowData $row): array
    {
        return [
            'event_id' => $row->eventId,
            'event' => $row->eventName,
            'category' => $row->categoryName,
            'stage' => $row->stage->label(),
            'stage_value' => $row->stage->value,
            'stage_color' => StateColors::stage($row->stage),
            'latest_version_id' => $row->latestVersionId,
            'official_version_id' => $row->officialVersionId,
            'release' => $this->releaseText($row),
            'published' => DisplayTimezone::format($row->publishedAt),
            'locked' => DisplayTimezone::format($row->lockedAt),
        ];
    }

    private function releaseText(LifecycleRowData $row): string
    {
        if ($row->officialVersionId === null || PublicationStatus::of($row->releaseAt, $row->publishedAt) !== PublicationStatus::NotPublished) {
            return DisplayTimezone::format($row->releaseAt);
        }

        return PublicationStatus::NotPublished->label(null);
    }

    private function reviewAction(): Action
    {
        return Action::make('review')
            ->label('Review')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (mixed $record): bool => $this->number($record, 'latest_version_id') !== null)
            ->url(function (mixed $record): ?string {
                $versionId = $this->number($record, 'latest_version_id');

                return $versionId === null ? null : ReviewPage::getUrl(['version' => $versionId]);
            });
    }

    private function lockAction(): Action
    {
        return Action::make('lock')
            ->label('Lock event')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('primary')
            ->requiresConfirmation()
            ->modalDescription('Locks the final ranking and every approved round result. Changing a locked result needs a reopen with a justification.')
            ->visible(fn (mixed $record): bool => PanelAccess::allows('lock') && $this->stageOf($record)?->canLock() === true)
            ->action(function (mixed $record, LockEventAction $lock): void {
                $eventId = $this->number($record, 'event_id');

                if ($eventId === null) {
                    abort(404);
                }

                try {
                    $lock->execute(PanelActor::current(), $eventId);
                } catch (ProblemException $problemException) {
                    VerificationActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Event locked')->send();
            });
    }

    private function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('warning')
            ->modalDescription('Starts a revision of the official final ranking. It stays official until the revision is approved. Edit the revision from its review page.')
            ->schema([
                Textarea::make('justification')
                    ->label('Justification')
                    ->required()
                    ->minLength(ReasonRule::REOPEN_MINIMUM)
                    ->maxLength(ReasonRule::MAXIMUM)
                    ->rows(3),
            ])
            ->visible(fn (mixed $record): bool => PanelAccess::allows('reopen') && $this->stageOf($record)?->canReopen() === true)
            ->action(function (array $data, mixed $record, ReopenResultAction $reopen, ResultVersions $versions): void {
                $official = $this->officialOf($record, $versions);
                $justification = is_string($data['justification'] ?? null) ? $data['justification'] : null;

                try {
                    $revision = $reopen->execute(PanelActor::current(), new ReopenResultData($official->id, $official->versionNumber, $justification));
                } catch (ProblemException $problemException) {
                    VerificationActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Result reopened')->send();

                $this->redirect(ReviewPage::getUrl(['version' => $revision->id]));
            });
    }

    private function officialOf(mixed $record, ResultVersions $versions): ResultVersionData
    {
        $versionId = $this->number($record, 'official_version_id');
        $official = $versionId === null ? null : $versions->find($versionId);

        if (! $official instanceof ResultVersionData) {
            abort(404);
        }

        return $official;
    }

    private function stageOf(mixed $record): ?LifecycleStage
    {
        return LifecycleStage::tryFrom($this->text($record, 'stage_value', ''));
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
