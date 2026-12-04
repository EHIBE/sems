<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Standings\Support\AwardPlaces;
use App\Features\Standings\Support\PointsText;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\Engines\ComputePageantRanking;
use App\Features\Verification\Actions\OpenTiebreakerAction;
use App\Features\Verification\DTOs\OpenTiebreakerData;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantScoresData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\DTOs\PageantSegmentStateData;
use App\Features\Verification\Support\AwardSuggestions;
use App\Features\Verification\Support\PageantScores;
use App\Features\Verification\Support\ScoreText;
use App\Filament\Components\Actions\JudgeScoresAction;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

final class PageantMonitorPage extends Page
{
    private const string POLL = '5s';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Pageant monitor';

    protected static ?string $title = 'Pageant monitor';

    protected static ?string $slug = 'pageant-monitor';

    protected static ?int $navigationSort = 1;

    #[Url]
    public string $pageant = '';

    private EventCatalog $events;

    private PageantScores $scores;

    private ResultVersions $versions;

    private ProgressBoard $judging;

    private AwardSuggestions $suggestions;

    /**
     * @var array<int, EventData>|null
     */
    private ?array $pageantsLoaded = null;

    private ?PageantScoresData $scoresLoaded = null;

    private ?PageantScoresData $officialLoaded = null;

    public static function canAccess(): bool
    {
        return PanelAccess::allows('review');
    }

    public function boot(EventCatalog $events, PageantScores $scores, ResultVersions $versions, ProgressBoard $judging, AwardSuggestions $suggestions): void
    {
        $this->suggestions = $suggestions;
        $this->events = $events;
        $this->scores = $scores;
        $this->versions = $versions;
        $this->judging = $judging;
        $this->pageantsLoaded = null;
        $this->scoresLoaded = null;
        $this->officialLoaded = null;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);

        $this->updatedPageant();
    }

    public function updatedPageant(): void
    {
        $this->scoresLoaded = null;
        $this->officialLoaded = null;
        $this->pageant = (string) $this->selected()?->id;
    }

    public function getSubheading(): string
    {
        return 'The newest result of every segment, approved or not, with the judges and a provisional crown order. It refreshes every 5 seconds. SSG sees approved results only.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('openTiebreaker')
                ->label('Open tiebreaker')
                ->icon(Heroicon::OutlinedScale)
                ->color('warning')
                ->visible(fn (): bool => PanelAccess::allows('openTiebreaker') && $this->tieOptions() !== [])
                ->modalHeading('Open a tiebreaker round')
                ->modalDescription('The judges of the chosen segment score only the tied candidates on the same criteria. Its approved result orders them among themselves. Every total and every other place stays the same.')
                ->modalSubmitActionLabel('Open tiebreaker')
                ->schema(fn (): array => [
                    Select::make('tie')
                        ->label('Tie in the crown')
                        ->options($this->tieOptions())
                        ->default(array_key_first($this->tieOptions()))
                        ->required()
                        ->native(false),
                    Select::make('segment_id')
                        ->label('Scored in')
                        ->options($this->judgedSegmentOptions())
                        ->default(array_key_first($this->judgedSegmentOptions()))
                        ->helperText('The guideline breaks a crown tie with another set of questions, so choose the Final Q and A.')
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data, OpenTiebreakerAction $open): void {
                    $pageant = $this->selected() ?? abort(404);

                    try {
                        $round = $open->execute(PanelActor::current(), new OpenTiebreakerData(
                            $pageant->id,
                            FormValues::integer($data['segment_id'] ?? null),
                            array_map(intval(...), explode(',', FormValues::text($data['tie'] ?? null))),
                        ));
                    } catch (ProblemException $problemException) {
                        ActionFeedback::halt($problemException);
                    }

                    $this->scoresLoaded = null;
                    $this->officialLoaded = null;

                    Notification::make()->success()->title($round->name.' opened')->body('The judges of the segment can score it now.')->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $pageants = $this->pageants();

        if ($pageants === []) {
            return $schema->components([
                Callout::make('There is no pageant in this edition')
                    ->description('A pageant shows here once SSG sets up an event as a pageant with its segments.')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->info(),
            ]);
        }

        $tabs = [];

        foreach ($pageants as $pageant) {
            $tabs[$pageant->id] = Tab::make($pageant->name);
        }

        return $schema->components([
            Tabs::make('Pageant')->livewireProperty('pageant')->tabs($tabs),
            Group::make(fn (): array => $this->live())->key('live')->poll(self::POLL),
        ]);
    }

    /**
     * @return list<Component>
     */
    private function live(): array
    {
        $scores = $this->pageantScores();

        if (! $scores instanceof PageantScoresData) {
            return [];
        }

        if ($scores->segments === []) {
            return [
                Callout::make('This pageant has no segments yet')
                    ->description('Segments and their weights are set up by SSG. The board fills in once they exist.')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->info(),
            ];
        }

        return [...$this->facts($scores), $this->segmentBoard($scores), $this->crownTable($scores), ...$this->tiebreakerSection($scores), ...$this->awardSection($scores)];
    }

    /**
     * @return list<Component>
     */
    private function facts(PageantScoresData $scores): array
    {
        $weights = $scores->weightTotalHundredths();
        $weightsAreValid = $weights === ComputePageantRanking::WEIGHT_TOTAL_HUNDREDTHS;
        $approved = count(array_filter($scores->segments, static fn (PageantSegmentStateData $state): bool => $state->isApproved()));
        [$crown, $crownColor, $crownIcon, $crownUrl] = $this->crownStatus($scores->pageant);

        $components = [
            Grid::make(['default' => 1, 'sm' => 3])->schema([
                TextEntry::make('weights')
                    ->label('Weights total')
                    ->state($this->percent($weights))
                    ->badge()
                    ->color($weightsAreValid ? 'success' : 'danger')
                    ->icon($weightsAreValid ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle),
                TextEntry::make('approved')
                    ->label('Segments approved')
                    ->state($approved.' of '.count($scores->segments))
                    ->weight(FontWeight::SemiBold)
                    ->icon(Heroicon::OutlinedCheckBadge),
                TextEntry::make('crown')
                    ->label('Crown')
                    ->state($crown)
                    ->badge()
                    ->color($crownColor)
                    ->icon($crownIcon)
                    ->url($crownUrl),
            ]),
        ];

        if (! $weightsAreValid) {
            $components[] = Callout::make('The segment weights total '.$this->percent($weights).', not 100%')
                ->description('The crown order is computed only when the weights total 100%. SSG corrects the weights on the pageant.')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->danger();
        }

        return $components;
    }

    /**
     * @return array{0: string, 1: string, 2: Heroicon, 3: string|null}
     */
    private function crownStatus(EventData $pageant): array
    {
        $newest = $this->versions->latestPerScope($pageant->id)[0] ?? null;

        if ($newest instanceof ResultVersionData && $newest->state === VersionState::Reopened) {
            return ['Reopened, waiting for COA', 'warning', Heroicon::OutlinedLockOpen, ReviewPage::getUrl(['version' => $newest->id])];
        }

        if ($pageant->officialVersionId !== null) {
            return ['Approved', 'success', Heroicon::OutlinedCheckBadge, null];
        }

        if ($newest instanceof ResultVersionData && $newest->state->isAwaitingReview()) {
            return ['Ready for COA review', 'warning', Heroicon::OutlinedMagnifyingGlass, ReviewPage::getUrl(['version' => $newest->id])];
        }

        return ['Provisional', 'gray', Heroicon::OutlinedClock, null];
    }

    private function segmentBoard(PageantScoresData $scores): Section
    {
        $rounds = $this->judgedRounds();
        $rows = [];

        foreach ($this->ordered($scores->segments) as $state) {
            $version = $state->version;
            $round = $rounds[$state->segment->id] ?? null;
            $rows[] = [
                'segment' => $this->shortName($scores->pageant, $state->segment),
                'weight' => $this->percent($state->segment->segmentWeightHundredths ?? 0),
                'state' => $version?->state,
                'version' => $version instanceof ResultVersionData ? 'Version '.$version->versionNumber.', '.DisplayTimezone::format($version->submittedAt) : null,
                'judges' => $round?->progressText(),
                'judging' => $round?->status(),
                'review' => $version instanceof ResultVersionData && $version->state->isAwaitingReview() ? ReviewPage::getUrl(['version' => $version->id]) : null,
            ];
        }

        $judged = [];

        foreach ($this->ordered($scores->segments) as $state) {
            $round = $rounds[$state->segment->id] ?? null;

            if ($round !== null) {
                $judged[$this->shortName($scores->pageant, $state->segment)] = [$round->eventId, $round->roundId];
            }
        }

        return Section::make('Segments')
            ->key('segments_section')
            ->description('The newest result of each segment in any state, heaviest weight first.')
            ->icon(Heroicon::OutlinedQueueList)
            ->headerActions([JudgeScoresAction::forSegments(static fn (): array => $judged, $scores->pageant->name)])
            ->schema([
                RepeatableEntry::make('segments')
                    ->hiddenLabel()
                    ->state($rows)
                    ->table([
                        TableColumn::make('Segment'),
                        TableColumn::make('Weight'),
                        TableColumn::make('Newest result'),
                        TableColumn::make('Version'),
                        TableColumn::make('Judges'),
                        TableColumn::make('Judging'),
                        TableColumn::make('Review'),
                    ])
                    ->schema([
                        TextEntry::make('segment')->hiddenLabel()->weight(FontWeight::SemiBold),
                        TextEntry::make('weight')->hiddenLabel(),
                        TextEntry::make('state')->hiddenLabel()->badge()->placeholder('No result yet'),
                        TextEntry::make('version')->hiddenLabel()->placeholder('-'),
                        TextEntry::make('judges')->hiddenLabel()->icon(Heroicon::OutlinedUserGroup)->placeholder('No judged round'),
                        TextEntry::make('judging')->hiddenLabel()->badge()->placeholder('-'),
                        TextEntry::make('review')
                            ->hiddenLabel()
                            ->formatStateUsing(static fn (): string => 'Open review')
                            ->url(static fn (?string $state): ?string => $state)
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->color('primary')
                            ->placeholder('-'),
                    ]),
            ]);
    }

    private function crownTable(PageantScoresData $scores): Section
    {
        $segments = $this->ordered($scores->segments);
        $waiting = array_values(array_map(
            fn (PageantSegmentStateData $state): string => $this->shortName($scores->pageant, $state->segment),
            array_filter($segments, static fn (PageantSegmentStateData $state): bool => ! $state->scores instanceof PageantSegmentScoresData),
        ));
        $isOfficial = $scores->pageant->officialVersionId !== null;
        $columns = [TableColumn::make('Place'), TableColumn::make('Team'), TableColumn::make('Entry')];
        $entries = [
            TextEntry::make('place')->hiddenLabel()->badge()->color('gray')->placeholder('-'),
            TextEntry::make('team')->hiddenLabel()->weight(FontWeight::Bold),
            TextEntry::make('entry')->hiddenLabel(),
        ];

        foreach ($segments as $state) {
            $columns[] = TableColumn::make($this->shortName($scores->pageant, $state->segment));
            $entries[] = TextEntry::make('segment_'.$state->segment->id)->hiddenLabel()->placeholder('-');
        }

        $columns[] = TableColumn::make('Weighted total');
        $entries[] = TextEntry::make('total')->hiddenLabel()->weight(FontWeight::Bold)->placeholder('-');

        $components = [];

        if ($waiting !== []) {
            $components[] = Callout::make('Waiting for: '.implode(', ', $waiting))
                ->description('Places show once every segment has a score. Each figure below is a segment score times its weight.')
                ->icon(Heroicon::OutlinedClock)
                ->warning();
        }

        $components[] = RepeatableEntry::make('crown')
            ->hiddenLabel()
            ->extraAttributes(['class' => 'sems-crown-table', 'tabindex' => '0', 'role' => 'region', 'aria-label' => 'Crown order, scrolls sideways'])
            ->state($this->crownRows($scores, $segments))
            ->table($columns)
            ->schema($entries);

        return Section::make($isOfficial ? 'Crown order: official' : 'Crown order: provisional')
            ->description($isOfficial
                ? 'Built from the approved segment scores and approved by COA.'
                : 'Built from the newest segment results, approved or not. It can still change.')
            ->icon($isOfficial ? Heroicon::OutlinedCheckBadge : Heroicon::OutlinedExclamationTriangle)
            ->iconColor($isOfficial ? 'success' : 'warning')
            ->schema($components);
    }

    /**
     * @param  list<PageantSegmentStateData>  $segments
     * @return list<array<string, string|null>>
     */
    private function crownRows(PageantScoresData $scores, array $segments): array
    {
        $placements = [];
        $entries = [];

        foreach ($scores->placements as $placement) {
            $placements[$placement->entryId] = $placement;
        }

        foreach ($scores->entries as $entry) {
            $entries[$entry->id] = $entry;
        }

        $rows = [];

        foreach (array_unique([...array_keys($placements), ...array_keys($entries)]) as $entryId) {
            $entry = $entries[$entryId] ?? null;

            if (! $entry instanceof EntryData) {
                continue;
            }

            $placement = $placements[$entryId] ?? null;
            $row = [
                'place' => $placement instanceof PageantPlacementData ? (string) $placement->rank : null,
                'team' => $entry->teamCode,
                'entry' => $entry->label ?? $entry->squadName,
                'total' => $placement instanceof PageantPlacementData ? FixedPoint::toStored($placement->totalThousandths, FixedPoint::THOUSANDTHS) : null,
            ];

            foreach ($segments as $state) {
                $row['segment_'.$state->segment->id] = $this->contribution($state, $entry->id, $placement);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function contribution(PageantSegmentStateData $state, int $entryId, ?PageantPlacementData $placement): ?string
    {
        $thousandths = $placement?->contributionsThousandths[$state->segment->id] ?? null;

        if ($thousandths === null && $state->scores instanceof PageantSegmentScoresData) {
            $thousandths = $state->scores->contributionThousandths($entryId);
        }

        return $thousandths === null ? null : FixedPoint::toStored($thousandths, FixedPoint::THOUSANDTHS);
    }

    /**
     * @return array<int, RoundProgressRow> The last judged round of each event, keyed by event id
     */
    private function judgedRounds(): array
    {
        $rounds = [];

        foreach ($this->judging->rows() as $row) {
            if (! isset($rounds[$row->eventId]) || $row->sequence >= $rounds[$row->eventId]->sequence) {
                $rounds[$row->eventId] = $row;
            }
        }

        return $rounds;
    }

    /**
     * @return list<Component>
     */
    private function tiebreakerSection(PageantScoresData $scores): array
    {
        if ($scores->tiebreakers === []) {
            return [];
        }

        $segments = [];

        foreach ($scores->segments as $state) {
            $segments[$state->segment->id] = $this->shortName($scores->pageant, $state->segment);
        }

        $rows = array_map(static fn (RoundData $round): array => [
            'round' => $round->name,
            'segment' => $segments[$round->eventId] ?? '-',
            'entries' => count($round->entryOrder).' candidates',
            'status' => $round->officialVersionId === null ? 'Waiting for the judges and COA' : 'Approved, applied to the crown',
        ], $scores->tiebreakers);

        return [
            Section::make('Tiebreakers')
                ->description('An approved tiebreaker orders only its tied candidates. Totals never change.')
                ->icon(Heroicon::OutlinedScale)
                ->schema([
                    RepeatableEntry::make('tiebreakers')
                        ->hiddenLabel()
                        ->state($rows)
                        ->table([TableColumn::make('Round'), TableColumn::make('Segment'), TableColumn::make('Tied'), TableColumn::make('Status')])
                        ->schema([
                            TextEntry::make('round')->hiddenLabel()->weight(FontWeight::SemiBold),
                            TextEntry::make('segment')->hiddenLabel(),
                            TextEntry::make('entries')->hiddenLabel(),
                            TextEntry::make('status')->hiddenLabel()->badge(),
                        ]),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private function awardSection(PageantScoresData $scores): array
    {
        $sets = $this->suggestions->forPageant($scores->pageant);

        if ($sets === []) {
            return [];
        }

        $codes = [];

        foreach ($scores->entries as $entry) {
            $codes[$entry->id] = $entry->teamCode.($entry->label === null ? '' : ' '.$entry->label);
        }

        $sections = [];

        foreach ($sets as $set) {
            $rows = [];
            $scoreOf = [];

            foreach ($set->suggestions as $suggestion) {
                $scoreOf[$suggestion->entryId] = $suggestion->scoreThousandths;
            }

            foreach ($set->award->pointsByPlace as $index => $points) {
                $place = $index + 1;
                $entries = $set->entriesAt($place);
                $rows[] = [
                    'place' => AwardPlaces::ordinal($place).' place, '.PointsText::fromTenths($points).' points',
                    'suggested' => $entries === [] ? null : implode(', ', array_map(static fn (int $id): string => $codes[$id] ?? (string) $id, $entries)).(count($entries) > 1 ? ' (tied, COA picks)' : ''),
                    'score' => $entries === [] ? null : ScoreText::fromThousandths($scoreOf[$entries[0]] ?? 0),
                    'confirmed' => isset($set->award->placedTeams[$place]) ? 'Confirmed' : null,
                ];
            }

            $sections[] = Section::make($set->award->title)
                ->description($set->isReady() ? 'Suggested from the approved segment scores after deductions. COA confirms each place in the final deliberation.' : 'Waiting for every linked segment to have an approved score.')
                ->icon(Heroicon::OutlinedTrophy)
                ->collapsible()
                ->schema([
                    RepeatableEntry::make('award_'.$set->award->id)
                        ->hiddenLabel()
                        ->state($rows)
                        ->table([TableColumn::make('Place'), TableColumn::make('Suggested'), TableColumn::make('Weighted score'), TableColumn::make('Status')])
                        ->schema([
                            TextEntry::make('place')->hiddenLabel()->weight(FontWeight::SemiBold),
                            TextEntry::make('suggested')->hiddenLabel()->placeholder('-'),
                            TextEntry::make('score')->hiddenLabel()->placeholder('-'),
                            TextEntry::make('confirmed')->hiddenLabel()->badge()->color('success')->placeholder('Not confirmed'),
                        ]),
                ]);
        }

        return $sections;
    }

    /**
     * @return array<string, string> Each tie of the crown built from approved segment scores, keyed by its entry ids
     */
    private function tieOptions(): array
    {
        $pageant = $this->selected();

        if (! $pageant instanceof EventData) {
            return [];
        }

        $official = $this->officialLoaded ??= $this->scores->official($pageant);
        $places = [];
        $labels = [];

        foreach ($official->entries as $entry) {
            $labels[$entry->id] = $entry->teamCode.($entry->label === null ? '' : ' '.$entry->label);
        }

        foreach ($official->placements as $placement) {
            $places[$placement->entryId] = $placement->rank;
        }

        $options = [];

        foreach ($official->ties() as $entryIds) {
            $options[implode(',', $entryIds)] = 'Place '.($places[$entryIds[0]] ?? 0).': '.implode(', ', array_map(static fn (int $id): string => $labels[$id] ?? (string) $id, $entryIds));
        }

        return $options;
    }

    /**
     * @return array<int, string> The judged segments, heaviest weight first
     */
    private function judgedSegmentOptions(): array
    {
        $scores = $this->pageantScores();
        $options = [];

        if (! $scores instanceof PageantScoresData) {
            return $options;
        }

        foreach ($this->ordered($scores->segments) as $state) {
            if ($state->segment->isJudged) {
                $options[$state->segment->id] = $this->shortName($scores->pageant, $state->segment);
            }
        }

        return $options;
    }

    /**
     * @param  list<PageantSegmentStateData>  $segments
     * @return list<PageantSegmentStateData>
     */
    private function ordered(array $segments): array
    {
        usort($segments, static fn (PageantSegmentStateData $left, PageantSegmentStateData $right): int => [$right->segment->segmentWeightHundredths ?? 0, $left->segment->name] <=> [$left->segment->segmentWeightHundredths ?? 0, $right->segment->name]);

        return $segments;
    }

    private function shortName(EventData $pageant, EventData $segment): string
    {
        $prefix = $pageant->name.', ';

        return str_starts_with($segment->name, $prefix) && $segment->name !== $prefix ? substr($segment->name, strlen($prefix)) : $segment->name;
    }

    private function percent(int $hundredths): string
    {
        return FixedPoint::toText($hundredths, FixedPoint::HUNDREDTHS).'%';
    }

    private function pageantScores(): ?PageantScoresData
    {
        $pageant = $this->selected();

        if (! $pageant instanceof EventData) {
            return null;
        }

        return $this->scoresLoaded ??= $this->scores->live($pageant);
    }

    private function selected(): ?EventData
    {
        $pageants = $this->pageants();

        return $pageants[(int) $this->pageant] ?? ($pageants[array_key_first($pageants) ?? 0] ?? null);
    }

    /**
     * @return array<int, EventData> The pageants of the current edition by name, keyed by event id
     */
    private function pageants(): array
    {
        if ($this->pageantsLoaded !== null) {
            return $this->pageantsLoaded;
        }

        $pageants = array_filter($this->events->forCurrentEdition(), static fn (EventData $event): bool => $event->isPageant);
        uasort($pageants, static fn (EventData $left, EventData $right): int => $left->name <=> $right->name);
        $keyed = [];

        foreach ($pageants as $pageant) {
            $keyed[$pageant->id] = $pageant;
        }

        return $this->pageantsLoaded = $keyed;
    }
}
