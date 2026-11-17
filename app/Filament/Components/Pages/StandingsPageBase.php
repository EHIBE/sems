<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\TiedGroupData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\PercentText;
use App\Features\Standings\Support\PointsText;
use App\Features\Standings\Support\TiedGroups;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Labels\StandingsLabels;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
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

abstract class StandingsPageBase extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Standings';

    protected static ?string $title = 'Standings';

    protected static ?string $slug = 'standings';

    protected static ?int $navigationSort = 1;

    public string $activeTab = 'official';

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    private StandingsQuery $standingsQuery;

    private TiedGroups $tiedGroups;

    private bool $standingsLoaded = false;

    private ?StandingsData $loadedStandings = null;

    public static function canAccess(): bool
    {
        return static::allows('viewAny');
    }

    public function boot(StandingsQuery $standingsQuery, TiedGroups $tiedGroups): void
    {
        $this->standingsQuery = $standingsQuery;
        $this->tiedGroups = $tiedGroups;
        $this->standingsLoaded = false;
        $this->loadedStandings = null;
    }

    public function mount(CurrentEdition $currentEdition): void
    {
        abort_unless(static::canAccess(), 403);

        $edition = $currentEdition->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';
    }

    public function updatedActiveTab(): void
    {
        $this->forgetStandings();
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName;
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
            Tabs::make('Standings view')
                ->livewireProperty('activeTab')
                ->tabs([
                    StandingView::Official->value => Tab::make('Official')->icon(Heroicon::OutlinedCheckBadge),
                    StandingView::Projected->value => Tab::make('Projected')->icon(Heroicon::OutlinedChartBar),
                ]),
            ...$this->notices(),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => $this->rankOf($record) === 1 ? Heroicon::OutlinedTrophy : null)
                    ->color(fn (mixed $record): string => $this->rankOf($record) === 1 ? 'success' : 'gray'),
                TextColumn::make('team')
                    ->label('Team')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['squad'] ?? null) ? $record['squad'] : ''),
                TextColumn::make('score')
                    ->label('Overall score')
                    ->weight(FontWeight::Bold)
                    ->tooltip('Sum of the weighted category scores, out of 100 percent')
                    ->visible(fn (): bool => $this->selectedStandings()?->isPercentage() === true),
                TextColumn::make('additions')
                    ->label('Additions')
                    ->placeholder('-')
                    ->tooltip('Special awards and daily rankings, already in the points')
                    ->visible(fn (): bool => array_any($this->selectedStandings()->rows ?? [], static fn (StandingRowData $row): bool => $row->additionsTenths !== 0)),
                TextColumn::make('points')
                    ->label('Points')
                    ->weight(FontWeight::Bold)
                    ->tooltip('Total points of the counted events and additions'),
                TextColumn::make('gold')->label('Gold')->tooltip('First places'),
                TextColumn::make('silver')->label('Silver')->tooltip('Second places'),
                TextColumn::make('bronze')->label('Bronze')->tooltip('Third places'),
                TextColumn::make('events')->label('Events counted')->toggleable(),
                TextColumn::make('forfeits')->label('Forfeits')->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->placeholder('-')
                    ->icon(fn (mixed $record): ?Heroicon => is_array($record) && ($record['status'] ?? null) !== null ? Heroicon::OutlinedScale : null)
                    ->color('warning')
                    ->tooltip('Tied teams wait for a '.BrandingLabel::tabulator().' tie decision'),
            ])
            ->recordActions([$this->breakdownAction()])
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('No standings yet')
            ->emptyStateDescription('Standings appear after the first result is approved or the standings are recomputed.');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ExportTableAction::make()
                ->report(ReportKind::Standings)
                ->projected(fn (): bool => $this->selectedView() === StandingView::Projected)
                ->edition(fn (): ?int => $this->editionId)
                ->visible(fn (): bool => $this->editionId !== null && ExportTableAction::allows(ReportKind::Standings)),
        ];
    }

    protected static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, StandingSnapshot::class);
    }

    protected function selectedView(): StandingView
    {
        return $this->activeTab === StandingView::Projected->value ? StandingView::Projected : StandingView::Official;
    }

    protected function standings(StandingView $view): ?StandingsData
    {
        if ($this->editionId === null) {
            return null;
        }

        return $this->standingsQuery->latest($this->editionId, $view);
    }

    protected function selectedStandings(): ?StandingsData
    {
        if (! $this->standingsLoaded) {
            $this->loadedStandings = $this->standings($this->selectedView());
            $this->standingsLoaded = true;
        }

        return $this->loadedStandings;
    }

    /**
     * @return list<TiedGroupData>
     */
    protected function tiedGroupsOf(?StandingsData $standings): array
    {
        return $standings instanceof StandingsData ? $this->tiedGroups->of($standings) : [];
    }

    protected function forgetStandings(): void
    {
        $this->standingsLoaded = false;
        $this->loadedStandings = null;
    }

    /**
     * @return list<Callout>
     */
    private function notices(): array
    {
        return [
            Callout::make(fn (): string => $this->selectedView() === StandingView::Projected
                ? 'Includes unverified results'
                : 'Official standings count approved and locked results only')
                ->description(fn (): string => $this->viewDescription())
                ->icon(fn (): Heroicon => $this->selectedView() === StandingView::Projected ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckBadge)
                ->status(fn (): string => $this->selectedView() === StandingView::Projected ? 'warning' : 'info'),
            Callout::make('Percentage-based overall scoring')
                ->description('Each category carries a share of 100 percent. A category winner earns its full share and the others earn it in proportion to their points. The overall score ranks the teams, then the tie-break rules.')
                ->icon(Heroicon::OutlinedChartPie)
                ->info()
                ->visible(fn (): bool => $this->selectedStandings()?->isPercentage() === true),
            Callout::make('Tied teams')
                ->description(fn (): string => 'No tie-break rule separates '.implode('; ', array_map(static fn (TiedGroupData $group): string => $group->label(), $this->tiedGroupsOf($this->selectedStandings()))).'. '.BrandingLabel::tabulator().' records a manual decision before the champion is certified.')
                ->icon(Heroicon::OutlinedScale)
                ->warning()
                ->visible(fn (): bool => $this->tiedGroupsOf($this->selectedStandings()) !== []),
        ];
    }

    private function viewDescription(): string
    {
        $standings = $this->selectedStandings();
        $computed = $standings instanceof StandingsData
            ? 'Last computed '.$standings->computedAt->setTimezone(DisplayTimezone::name())->format('j M Y H:i').' Manila time.'
            : 'Nothing has been computed for this view yet.';

        return $this->selectedView() === StandingView::Projected
            ? 'Projected standings add results that '.BrandingLabel::tabulator().' has not approved yet, so they can still change. '.$computed
            : $computed;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        $standings = $this->selectedStandings();

        if (! $standings instanceof StandingsData) {
            return [];
        }

        $records = [];

        foreach ($standings->rows as $row) {
            $records[$row->teamId] = [
                'team_id' => $row->teamId,
                'rank' => $row->rank,
                'team' => $row->teamCode,
                'squad' => $row->squadName,
                'score' => $row->scoreHundredths === null ? null : PercentText::fromHundredths($row->scoreHundredths).' %',
                'additions' => $row->additionsTenths === 0 ? null : '+'.PointsText::fromTenths($row->additionsTenths),
                'points' => PointsText::fromTenths($row->totalPointsTenths),
                'gold' => $row->gold,
                'silver' => $row->silver,
                'bronze' => $row->bronze,
                'events' => $row->eventsCounted,
                'forfeits' => $row->forfeitCount,
                'status' => $row->tied ? 'Tied' : null,
            ];
        }

        return $records;
    }

    private function breakdownAction(): Action
    {
        return Action::make('breakdown')
            ->label('Breakdown')
            ->icon(Heroicon::OutlinedListBullet)
            ->modalHeading(fn (mixed $record): string => $this->breakdownHeading($this->rowOf($record)))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema(fn (mixed $record): array => $this->breakdownComponents($this->rowOf($record)));
    }

    private function rankOf(mixed $record): ?int
    {
        $rank = is_array($record) ? ($record['rank'] ?? null) : null;

        return is_int($rank) ? $rank : null;
    }

    private function rowOf(mixed $record): ?StandingRowData
    {
        $teamId = is_array($record) ? ($record['team_id'] ?? null) : null;
        $standings = $this->selectedStandings();

        if (! is_int($teamId) || ! $standings instanceof StandingsData) {
            return null;
        }

        return array_find($standings->rows, static fn (StandingRowData $row): bool => $row->teamId === $teamId);
    }

    private function breakdownHeading(?StandingRowData $row): string
    {
        return $row instanceof StandingRowData
            ? $row->teamCode.' '.$row->squadName.': '.StandingsLabels::score($row)
            : 'Breakdown';
    }

    /**
     * @return array<int, Text|UnorderedList>
     */
    private function breakdownComponents(?StandingRowData $row): array
    {
        if (! $row instanceof StandingRowData || ($row->lines === [] && $row->additionsByDay === [])) {
            return [Text::make('No counted results for this team yet.')];
        }

        $additions = $row->additionsByDay === [] ? [] : [
            Text::make('Additions, added to the total only'),
            UnorderedList::make(StandingsLabels::additions($row))->columns(1),
            Text::make('Total: '.PointsText::fromTenths($row->totalPointsTenths).' points'),
        ];

        if ($row->categoryScores === []) {
            return [UnorderedList::make(array_map(StandingsLabels::line(...), $row->lines))->columns(1), ...$additions];
        }

        return [
            Text::make('By category'),
            UnorderedList::make(array_map(StandingsLabels::category(...), $row->categoryScores))->columns(1),
            Text::make('By event'),
            UnorderedList::make(array_map(StandingsLabels::line(...), $row->lines))->columns(1),
            ...$additions,
        ];
    }
}
