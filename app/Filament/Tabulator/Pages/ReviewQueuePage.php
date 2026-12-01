<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Submissions\Enums\ResultPathStep;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Features\Verification\Support\QueueAge;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Filters\QueueFilters;
use App\Filament\Components\Labels\StateColors;
use App\Filament\Components\Notification\VerificationActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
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
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use UnitEnum;

final class ReviewQueuePage extends Page implements HasTable
{
    use InteractsWithTable;

    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Verification;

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
        $waiting = self::waiting();

        if ($waiting === []) {
            return null;
        }

        return count($waiting) >= ReviewQueue::MAX_ROWS ? ReviewQueue::MAX_ROWS.'+' : (string) count($waiting);
    }

    public static function getNavigationBadgeColor(): string
    {
        return array_any(self::waiting(), static fn (ReviewQueueRowData $row): bool => $row->ageBand === QueueAge::OVERDUE) ? 'warning' : 'primary';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Results waiting for review';
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function getSubheading(): string
    {
        return 'Oldest results first. Open a result to claim it, then approve, correct or reject it.';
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
                    ->icon(fn (mixed $record): Heroicon => StateColors::ageBandIcon($this->text($record, 'age_band', 'success')))
                    ->color(fn (mixed $record): string => $this->text($record, 'age_band', 'gray'))
                    ->tooltip(fn (mixed $record): string => 'Submitted '.$this->text($record, 'submitted_at', '-').' ('.DisplayTimezone::name().')'),
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => $this->text($record, 'category', '')),
                TextColumn::make('scope')->label('Result')->icon(Heroicon::OutlinedTrophy)->iconColor('gray')->visibleFrom('md'),
                TextColumn::make('version')->label('Version')->badge()->color('gray')->visibleFrom('md'),
                TextColumn::make('state')
                    ->label('State')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => VersionState::tryFrom($this->text($record, 'state_value', ''))?->getIcon())
                    ->color(fn (mixed $record): string => $this->text($record, 'state_color', 'gray'))
                    ->description(fn (mixed $record): ?View => $this->path($record)),
                TextColumn::make('volunteer')
                    ->label('Entered by')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->iconColor('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('claimed_by')
                    ->label('Reviewing')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconColor('gray')
                    ->tooltip('The '.BrandingLabel::role(Role::Tabulator).' who holds the claim and when it runs out')
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('photos')
                    ->label('Photos')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color(fn (mixed $record): string => $this->flag($record, 'photos_complete') ? 'success' : 'warning')
                    ->tooltip('Score-sheet photos received of expected')
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->recordActions([RowActionGroup::make([$this->openAction(), $this->reviewAction()])])
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->poll('15s')
            ->emptyStateIcon(Heroicon::OutlinedInboxStack)
            ->emptyStateHeading('Nothing is waiting for review')
            ->emptyStateDescription('Results appear here, oldest first, as soon as a volunteer submits them.');
    }

    /**
     * @return list<ReviewQueueRowData>
     */
    private static function waiting(): array
    {
        if (! self::canAccess()) {
            return [];
        }

        return resolve(ReviewQueue::class)->rows(new ReviewQueueFilter);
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
            'submitted_at' => DisplayTimezone::format($row->submittedAt),
            'photos_complete' => $row->photosReceived >= $row->photosExpected,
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
                    VerificationActionFeedback::halt($problemException);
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

    private function path(mixed $record): ?View
    {
        $state = VersionState::tryFrom($this->text($record, 'state_value', ''));
        $step = $state instanceof VersionState ? ResultPathStep::of($state, false) : null;

        return $step instanceof ResultPathStep ? view('filament.components.result-path', ['current' => $step->value]) : null;
    }

    private function text(mixed $record, string $key, string $fallback): string
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_string($value) ? $value : $fallback;
    }

    private function flag(mixed $record, string $key): bool
    {
        return is_array($record) && ($record[$key] ?? false) === true;
    }

    private function number(mixed $record, string $key): ?int
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_numeric($value) ? (int) $value : null;
    }
}
