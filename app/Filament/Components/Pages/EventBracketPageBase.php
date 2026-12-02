<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\SessionRules;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\Actions\SettleLeagueTieAction;
use App\Features\Scoring\Actions\SwapBracketTeamsAction;
use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\LeagueRowData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\DTOs\SettleLeagueTieData;
use App\Features\Scoring\DTOs\SwapBracketTeamsData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\BracketPlanners;
use App\Features\Scoring\Support\LeagueFinal;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;

abstract class EventBracketPageBase extends Page
{
    use HaltsOnProblem;
    use InteractsWithRecord;

    protected static ?string $breadcrumb = 'Bracket';

    protected string $view = 'filament.bracket.page';

    #[Locked]
    public bool $isWhatIfMode = false;

    #[Locked]
    public bool $isPreview = false;

    /**
     * @var array<int, int>
     */
    #[Locked]
    public array $picks = [];

    /**
     * @var list<int>
     */
    #[Locked]
    public array $seeding = [];

    #[Locked]
    public bool $withThirdPlace = true;

    private BracketView $bracketViews;

    private EventCatalog $events;

    private RoundCatalog $rounds;

    private BracketPlanners $planners;

    private SessionRules $schedule;

    private Clock $clock;

    private RoundAccess $access;

    private ?BracketViewData $loadedView = null;

    /**
     * @var array<int, EntryData>|null
     */
    private ?array $loadedEntries = null;

    /**
     * @var array<int, RoundData>|null
     */
    private ?array $loadedRounds = null;

    /**
     * @var array<int, string>|null
     */
    private ?array $loadedVenues = null;

    public static function canAccess(array $parameters = []): bool
    {
        $actor = self::currentActor();

        return $actor instanceof ActorData && resolve(RoundAccess::class)->canRead($actor);
    }

    public function boot(BracketView $bracketViews, EventCatalog $events, RoundCatalog $rounds, BracketPlanners $planners, SessionRules $schedule, Clock $clock, RoundAccess $access): void
    {
        $this->bracketViews = $bracketViews;
        $this->events = $events;
        $this->rounds = $rounds;
        $this->planners = $planners;
        $this->schedule = $schedule;
        $this->clock = $clock;
        $this->access = $access;
        $this->forget();
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->seeding = $this->seedingOrder();
    }

    public function getTitle(): string
    {
        return $this->event()->name.' bracket';
    }

    public function bracketView(): BracketViewData
    {
        return $this->loadedView ??= $this->isPreview ? $this->previewView() : $this->bracketViews->forEvent($this->event()->id, $this->validPicks());
    }

    public function competitionFormat(): CompetitionFormat
    {
        return $this->event()->competition_format;
    }

    /**
     * @return list<array{title: string, pairs: bool, slots: list<array{match: ?BracketMatchViewData, joinsIn: bool, joinsOut: bool}>}>
     */
    public function columns(BracketSide $side): array
    {
        $byRound = [];

        foreach ($this->bracketView()->inBracket($side) as $match) {
            $byRound[$match->bracketRound][$match->bracketPosition] = $match;
        }

        if ($byRound === []) {
            return [];
        }

        ksort($byRound);
        $last = max(array_keys($byRound));
        $columns = [];

        foreach ($byRound as $round => $positions) {
            $count = max($this->slotCount($side, $round), max(array_keys($positions)));
            $slots = [];

            for ($position = 1; $position <= $count; $position++) {
                $slots[] = $positions[$position] ?? null;
            }

            $columns[] = ['title' => $this->columnTitle($side, $round, $last), 'pairs' => false, 'slots' => $slots];
        }

        foreach ($columns as $index => $column) {
            $next = $columns[$index + 1] ?? null;
            $columns[$index]['pairs'] = $next !== null && count($next['slots']) * 2 === count($column['slots']);
        }

        $linked = [];

        foreach ($columns as $index => $column) {
            $next = $columns[$index + 1] ?? null;
            $slots = [];

            foreach ($column['slots'] as $position => $match) {
                $target = $next === null ? null : ($next['slots'][$column['pairs'] ? intdiv($position, 2) : $position] ?? null);
                $slots[] = [
                    'match' => $match,
                    'joinsIn' => $match instanceof BracketMatchViewData && $this->feedsInto($columns[$index - 1] ?? null, $position),
                    'joinsOut' => $match instanceof BracketMatchViewData && $target instanceof BracketMatchViewData,
                ];
            }

            $linked[] = ['title' => $column['title'], 'pairs' => $column['pairs'], 'slots' => $slots];
        }

        return $linked;
    }

    public function entryOf(?int $entryId): ?EntryData
    {
        if ($entryId === null) {
            return null;
        }

        if ($this->loadedEntries === null) {
            $this->loadedEntries = [];

            foreach ($this->events->entries($this->event()->id) as $entry) {
                $this->loadedEntries[$entry->id] = $entry;
            }
        }

        return $this->loadedEntries[$entryId] ?? null;
    }

    public function swatchOf(?int $entryId): ?string
    {
        $fill = $this->entryOf($entryId)?->colorFill;

        return $fill !== null && preg_match('/^#[0-9a-fA-F]{6}$/', $fill) === 1 ? $fill : null;
    }

    public function scoreText(?int $thousandths, bool $signed = false): string
    {
        if ($thousandths === null) {
            return '-';
        }

        $sign = $thousandths < 0 ? '-' : ($signed && $thousandths > 0 ? '+' : '');
        $absolute = abs($thousandths);
        $fraction = rtrim(sprintf('%03d', $absolute % 1000), '0');

        return $sign.intdiv($absolute, 1000).($fraction === '' ? '' : '.'.$fraction);
    }

    /**
     * @return array{datetime: ?string, time: ?string, venue: ?string}
     */
    public function scheduleOf(int $roundId): array
    {
        $round = $this->isPreview ? null : ($this->roundMap()[$roundId] ?? null);

        if (! $round instanceof RoundData) {
            return ['datetime' => null, 'time' => null, 'venue' => null];
        }

        $venues = $this->loadedVenues ??= $this->schedule->venueOptions();

        return [
            'datetime' => $round->startsAt?->setTimezone(DisplayTimezone::name())->toIso8601String(),
            'time' => $round->startsAt instanceof CarbonImmutable ? DisplayTimezone::format($round->startsAt, 'D j M, g:i A') : null,
            'venue' => $round->venueId === null ? null : ($venues[$round->venueId] ?? null),
        ];
    }

    public function canPick(BracketMatchViewData $match): bool
    {
        return ($this->isWhatIfMode || $this->isPreview)
            && $this->canManage()
            && in_array($match->state, [MatchState::Ready, MatchState::WhatIf], true)
            && $match->first->entryId !== null
            && $match->second->entryId !== null;
    }

    public function pick(int $roundId, int $side): void
    {
        abort_unless($this->canManage(), 403);
        abort_unless(in_array($side, RoundSideData::SIDES, true), 422);

        $matches = $this->bracketView()->matches;
        $position = array_find_key($matches, static fn (BracketMatchViewData $match): bool => $match->roundId === $roundId);

        abort_if($position === null || ! $this->canPick($matches[$position]), 404);

        if (($this->picks[$roundId] ?? null) === $side) {
            unset($this->picks[$roundId]);
        } else {
            $this->picks[$roundId] = $side;
        }

        foreach (array_slice($matches, $position + 1) as $later) {
            unset($this->picks[$later->roundId]);
        }

        $this->forget();
    }

    /**
     * @return list<array{entryId: int, cells: list<array{entryId: int, text: string, isSelf: bool, outcome: 'won'|'lost'|'drawn'|null}>}>
     */
    public function matrix(): array
    {
        $view = $this->bracketView();
        $order = array_map(static fn (LeagueRowData $row): int => $row->entryId, $view->league);

        if ($order === []) {
            $order = array_keys($view->teams);
        }

        $rows = [];

        foreach ($order as $entryId) {
            $cells = [];

            foreach ($order as $otherId) {
                $cells[] = $this->cell($view, $entryId, $otherId);
            }

            $rows[] = ['entryId' => $entryId, 'cells' => $cells];
        }

        return $rows;
    }

    /**
     * @return list<array{place: int, entryId: int}>
     */
    public function placings(): array
    {
        $placings = [];

        foreach ($this->bracketView()->places as $entryId => $place) {
            $placings[] = ['place' => $place, 'entryId' => $entryId];
        }

        usort($placings, static fn (array $left, array $right): int => [$left['place'], $left['entryId']] <=> [$right['place'], $right['entryId']]);

        return $placings;
    }

    /**
     * @return array{datetime: string, time: string}
     */
    public function updatedAt(): array
    {
        $now = $this->clock->now();

        return ['datetime' => $now->toIso8601String(), 'time' => DisplayTimezone::format($now, 'g:i:s A')];
    }

    public function editMatchAction(): Action
    {
        return Action::make('editMatch')
            ->label('Edit match')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->link()
            ->size('sm')
            ->modalHeading('Edit match')
            ->modalDescription('Change the name, time and venue. The teams stay as they are.')
            ->visible(fn (array $arguments): bool => $this->canManage() && ! $this->isPreview && $this->generatedRound($arguments) instanceof RoundData)
            ->authorize(fn (): bool => $this->canManage())
            ->fillForm(function (array $arguments): array {
                $round = $this->requireGeneratedRound($arguments);

                return [
                    'name' => $round->name,
                    'starts_at' => $round->startsAt,
                    'ends_at' => $round->endsAt,
                    'venue_id' => $round->venueId,
                    'day_number' => $round->dayNumber,
                ];
            })
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->label('Match name')->trim()->required()->maxLength(255)->columnSpanFull(),
                    ...Round::getScheduleFields(),
                ]),
            ])
            ->action(function (array $arguments, array $data, SaveRoundAction $saveRound): void {
                abort_unless($this->canManage(), 403);

                $round = $this->requireGeneratedRound($arguments);
                $choices = [];

                foreach ($round->sides as $side) {
                    $choices['side_'.$side->side] = $side->choice();
                }

                try {
                    $saveRound->execute(PanelActor::current(), SaveRoundData::fromForm([
                        ...$choices,
                        'event_id' => $round->eventId,
                        'name' => $data['name'] ?? $round->name,
                        'sequence' => $round->sequence,
                        'kind' => $round->kind->value,
                        'format' => $round->format->value,
                        'entry_order' => $round->entryOrder,
                        'venue_id' => $data['venue_id'] ?? null,
                        'starts_at' => $data['starts_at'] ?? null,
                        'ends_at' => $data['ends_at'] ?? null,
                        'day_number' => $data['day_number'] ?? null,
                    ], $round->id));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                $this->forget();
                Notification::make()->success()->title('Match saved')->send();
            });
    }

    public function swapTeamAction(): Action
    {
        return Action::make('swapTeam')
            ->label('Swap team')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->link()
            ->size('sm')
            ->modalHeading('Swap team')
            ->modalDescription('The chosen team takes this place in the bracket and this team takes theirs.')
            ->visible(fn (array $arguments): bool => $this->canManage() && ! $this->isPreview && ! $this->isWhatIfMode && ! $this->hasStarted() && $this->entryOfSide($arguments) !== null)
            ->authorize(fn (): bool => $this->canManage())
            ->schema(fn (): array => [
                Select::make('team')
                    ->label('Swap with')
                    ->required()
                    ->native(false)
                    ->options($this->swapOptions()),
            ])
            ->action(function (array $arguments, array $data, SwapBracketTeamsAction $swap): void {
                abort_unless($this->canManage(), 403);

                $current = $this->entryOfSide($arguments);
                $chosen = $data['team'] ?? null;

                abort_if($current === null || ! is_numeric($chosen), 404);

                try {
                    $swap->execute(PanelActor::current(), new SwapBracketTeamsData($this->event()->id, $current, (int) $chosen));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                $this->picks = [];
                $this->forget();
                Notification::make()->success()->title('Teams swapped')->send();
            });
    }

    public function reviewResultAction(): Action
    {
        return Action::make('reviewResult')
            ->label('Review result')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->link()
            ->size('sm')
            ->visible(fn (array $arguments): bool => ! $this->isPreview && ! $this->isWhatIfMode && $this->reviewUrlFor($arguments) !== null)
            ->url(fn (array $arguments): ?string => $this->reviewUrlFor($arguments));
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->buildBracketAction(),
            $this->previewAction(),
            $this->whatIfAction(),
            $this->resetWhatIfAction(),
            $this->settleLeagueTieAction(),
        ];
    }

    private function settleLeagueTieAction(): Action
    {
        return Action::make('settleLeagueTie')
            ->label('Settle league tie')
            ->icon(Heroicon::OutlinedScale)
            ->color('warning')
            ->visible(fn (): bool => $this->canSettleLeagueTie() && ! $this->isPreview && ! $this->isWhatIfMode && $this->isWaitingForLeagueTie())
            ->authorize(fn (): bool => $this->canSettleLeagueTie())
            ->modalHeading('Settle the league tie')
            ->modalDescription('The league table cannot tell who plays the final. Record the decision the guideline or the event officials made.')
            ->schema(fn (): array => [
                Select::make('first')->label('Final, side 1')->required()->native(false)->options($this->leagueTieOptions()),
                Select::make('second')->label('Final, side 2')->required()->native(false)->options($this->leagueTieOptions())->different('first'),
                Textarea::make('reason')->label('Reason')->required()->maxLength(SettleLeagueTieData::MAX_REASON_LENGTH)->rows(3),
            ])
            ->action(function (array $data, SettleLeagueTieAction $settle): void {
                abort_unless($this->canSettleLeagueTie(), 403);

                $first = $data['first'] ?? null;
                $second = $data['second'] ?? null;
                $reason = $data['reason'] ?? null;

                abort_unless(is_numeric($first) && is_numeric($second) && is_string($reason), 422);

                try {
                    $settle->execute(PanelActor::current(), new SettleLeagueTieData($this->event()->id, (int) $first, (int) $second, $reason));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                $this->forget();
                Notification::make()->success()->title('League tie settled')->send();
            });
    }

    private function canSettleLeagueTie(): bool
    {
        $actor = self::currentActor();

        return $actor instanceof ActorData && $this->access->canSettleLeagueTie($actor);
    }

    private function isWaitingForLeagueTie(): bool
    {
        return array_any($this->bracketView()->matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Final && $match->first->placeholder === LeagueFinal::TIE_PLACEHOLDER);
    }

    /**
     * @return array<int, string>
     */
    private function leagueTieOptions(): array
    {
        $options = [];

        foreach (LeagueFinal::candidates($this->bracketView()->league) as $entryId) {
            $entry = $this->entryOf($entryId);
            $options[$entryId] = $entry instanceof EntryData ? $entry->code().' - '.$entry->squadName : (string) $entryId;
        }

        return $options;
    }

    protected function reviewUrl(?int $versionId, int $eventId): ?string
    {
        return null;
    }

    protected function canManage(): bool
    {
        $actor = self::currentActor();

        return $actor instanceof ActorData && $this->access->canManage($actor);
    }

    protected function event(): Event
    {
        $record = $this->getRecord();

        return $record instanceof Event ? $record : abort(404);
    }

    private static function currentActor(): ?ActorData
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor ? $user->toActorData() : null;
    }

    private function buildBracketAction(): Action
    {
        return Action::make('buildBracket')
            ->label(fn (): string => $this->isRemoval() ? 'Remove bracket' : ($this->hasGenerated() ? 'Rebuild bracket' : 'Build bracket'))
            ->icon(fn (): Heroicon => $this->isRemoval() ? Heroicon::OutlinedTrash : Heroicon::OutlinedWrenchScrewdriver)
            ->color(fn (): string => $this->isRemoval() ? 'danger' : 'primary')
            ->visible(fn (): bool => $this->canManage() && ($this->competitionFormat()->isGenerated() || $this->hasGenerated()))
            ->authorize(fn (): bool => $this->canManage())
            ->requiresConfirmation(fn (): bool => $this->isRemoval())
            ->modalHeading(fn (): string => $this->isRemoval() ? 'Remove the bracket' : 'Seed the teams')
            ->modalDescription(fn (): string => $this->isRemoval() ? 'Every generated match of this event is deleted.' : 'Seed 1 meets the lowest seed. The top seeds get the byes.')
            ->fillForm(fn (): array => $this->seedState())
            ->schema(fn (): array => $this->isRemoval() ? [] : $this->seedFields())
            ->action(function (array $data, GenerateBracketAction $generate): void {
                abort_unless($this->canManage(), 403);

                $removal = $this->isRemoval();
                $withThirdPlace = $this->competitionFormat() === CompetitionFormat::SingleElimination && ($data['with_third_place'] ?? false) === true;

                try {
                    $generate->execute(PanelActor::current(), new GenerateBracketData($this->event()->id, $removal ? [] : $this->seedingFrom($data), $withThirdPlace));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                $this->isPreview = false;
                $this->isWhatIfMode = false;
                $this->picks = [];
                $this->withThirdPlace = $withThirdPlace;
                $this->forget();
                Notification::make()->success()->title($removal ? 'Bracket removed' : 'Bracket built')->send();
            });
    }

    private function previewAction(): Action
    {
        return Action::make('preview')
            ->label(fn (): string => $this->isPreview ? 'Stop preview' : 'Preview, not saved')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (): bool => $this->canManage() && $this->competitionFormat()->isGenerated())
            ->authorize(fn (): bool => $this->canManage())
            ->modalHeading('Preview the bracket')
            ->modalDescription('Nothing is saved. Seed 1 meets the lowest seed. The top seeds get the byes.')
            ->fillForm(fn (): array => $this->seedState())
            ->schema(fn (): array => $this->isPreview ? [] : $this->seedFields())
            ->action(function (array $data): void {
                abort_unless($this->canManage(), 403);

                $this->picks = [];

                if ($this->isPreview) {
                    $this->isPreview = false;
                    $this->forget();

                    return;
                }

                $this->seeding = $this->seedingFrom($data);
                $this->withThirdPlace = $this->competitionFormat() === CompetitionFormat::SingleElimination && ($data['with_third_place'] ?? false) === true;
                $this->isPreview = true;
                $this->isWhatIfMode = false;
                $this->forget();
            });
    }

    private function whatIfAction(): Action
    {
        return Action::make('whatIf')
            ->label('What if')
            ->icon(Heroicon::OutlinedSparkles)
            ->color(fn (): string => $this->isWhatIfMode ? 'warning' : 'gray')
            ->visible(fn (): bool => $this->canManage() && ! $this->isPreview && $this->hasGenerated())
            ->authorize(fn (): bool => $this->canManage())
            ->action(function (): void {
                abort_unless($this->canManage(), 403);

                $this->isWhatIfMode = ! $this->isWhatIfMode;
                $this->picks = [];
                $this->forget();
            });
    }

    private function resetWhatIfAction(): Action
    {
        return Action::make('resetWhatIf')
            ->label('Reset what if')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (): bool => $this->canManage() && $this->picks !== [])
            ->authorize(fn (): bool => $this->canManage())
            ->action(function (): void {
                abort_unless($this->canManage(), 403);

                $this->picks = [];
                $this->forget();
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function seedState(): array
    {
        $state = ['with_third_place' => $this->withThirdPlace];

        foreach ($this->seedingOrder() as $index => $entryId) {
            $state['seed_'.($index + 1)] = $entryId;
        }

        return $state;
    }

    /**
     * @return list<Select|Toggle>
     */
    private function seedFields(): array
    {
        $options = [];

        foreach ($this->events->entries($this->event()->id) as $entry) {
            $options[$entry->id] = $entry->teamCode.' - '.$entry->squadName.($entry->label === null ? '' : ' ('.$entry->label.')');
        }

        $fields = [];
        $count = count($options);

        for ($seed = 1; $seed <= $count; $seed++) {
            $fields[] = Select::make('seed_'.$seed)
                ->label('Seed '.$seed)
                ->options($options)
                ->required()
                ->native(false)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $seed, $count): void {
                    $others = [];

                    for ($other = 1; $other <= $count; $other++) {
                        $chosen = $get('seed_'.$other);
                        $others[] = $other === $seed || ! is_scalar($chosen) ? '' : (string) $chosen;
                    }

                    if (is_scalar($value) && in_array((string) $value, $others, true)) {
                        $fail('Each team can take only one seed.');
                    }
                });
        }

        if ($this->competitionFormat() === CompetitionFormat::SingleElimination) {
            $fields[] = Toggle::make('with_third_place')->label('Battle for Third');
        }

        return $fields;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<int>
     */
    private function seedingFrom(array $data): array
    {
        $seeding = [];

        for ($seed = 1; is_numeric($data['seed_'.$seed] ?? null); $seed++) {
            $seeding[] = (int) $data['seed_'.$seed];
        }

        return $seeding;
    }

    /**
     * @return list<int>
     */
    private function seedingOrder(): array
    {
        $entryIds = array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($this->event()->id));
        $kept = array_values(array_unique(array_filter($this->seeding, static fn (int $id): bool => in_array($id, $entryIds, true))));

        return [...$kept, ...array_values(array_diff($entryIds, $kept))];
    }

    /**
     * @return array<int, int>
     */
    private function validPicks(): array
    {
        return array_filter($this->picks, static fn (int $side): bool => in_array($side, RoundSideData::SIDES, true));
    }

    private function previewView(): BracketViewData
    {
        $planner = $this->planners->for($this->competitionFormat());
        $seeding = $this->seedingOrder();

        if (! $planner instanceof BracketPlanner) {
            return new BracketViewData([], [], [], [], false);
        }

        try {
            $plan = $planner->execute(new BracketPlanInput($seeding, $this->withThirdPlace));
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();

            return new BracketViewData([], [], [], [], false);
        }

        return $this->bracketViews->preview($this->event()->id, $plan, $seeding, $this->validPicks());
    }

    private function forget(): void
    {
        $this->loadedView = null;
        $this->loadedRounds = null;
        $this->loadedEntries = null;
    }

    /**
     * @return array<int, RoundData>
     */
    private function roundMap(): array
    {
        if ($this->loadedRounds === null) {
            $this->loadedRounds = [];

            foreach ($this->rounds->forEvent($this->event()->id) as $round) {
                $this->loadedRounds[$round->id] = $round;
            }
        }

        return $this->loadedRounds;
    }

    private function hasGenerated(): bool
    {
        return array_any($this->roundMap(), static fn (RoundData $round): bool => $round->isGenerated());
    }

    private function isRemoval(): bool
    {
        return ! $this->competitionFormat()->isGenerated() && $this->hasGenerated();
    }

    private function hasStarted(): bool
    {
        return array_any($this->bracketView()->matches, static fn (BracketMatchViewData $match): bool => in_array($match->state, [MatchState::AwaitingApproval, MatchState::Decided, MatchState::Drawn], true));
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    private function generatedRound(array $arguments): ?RoundData
    {
        $id = $arguments['round'] ?? null;
        $round = is_int($id) ? ($this->roundMap()[$id] ?? null) : null;

        return $round instanceof RoundData && $round->eventId === $this->event()->id && $round->isGenerated() ? $round : null;
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    private function requireGeneratedRound(array $arguments): RoundData
    {
        return $this->generatedRound($arguments) ?? abort(404);
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    private function entryOfSide(array $arguments): ?int
    {
        $side = $arguments['side'] ?? null;
        $round = $this->generatedRound($arguments);

        if (! is_int($side) || ! $round instanceof RoundData) {
            return null;
        }

        $data = array_find($round->sides, static fn (RoundSideData $candidate): bool => $candidate->side === $side);

        return $data instanceof RoundSideData && ! $data->isSourced() ? $data->eventEntryId : null;
    }

    /**
     * @return array<int, string>
     */
    private function swapOptions(): array
    {
        $options = [];

        foreach (array_keys($this->bracketView()->teams) as $entryId) {
            $entry = $this->entryOf($entryId);

            if ($entry instanceof EntryData) {
                $options[$entryId] = $entry->code().' - '.$entry->squadName;
            }
        }

        return $options;
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    private function reviewUrlFor(array $arguments): ?string
    {
        $round = $this->generatedRound($arguments);
        $match = $round instanceof RoundData ? array_find($this->bracketView()->matches, static fn (BracketMatchViewData $candidate): bool => $candidate->roundId === $round->id) : null;

        if (! $round instanceof RoundData || ! $match instanceof BracketMatchViewData) {
            return null;
        }

        if (! in_array($match->state, [MatchState::AwaitingApproval, MatchState::Decided, MatchState::Drawn], true)) {
            return null;
        }

        return $this->reviewUrl($round->officialVersionId, $round->eventId);
    }

    /**
     * @param  array{title: string, pairs: bool, slots: list<?BracketMatchViewData>}|null  $previous
     */
    private function feedsInto(?array $previous, int $position): bool
    {
        if ($previous === null) {
            return false;
        }

        $feeders = $previous['pairs'] ? [2 * $position, 2 * $position + 1] : [$position];

        return array_any($feeders, static fn (int $feeder): bool => ($previous['slots'][$feeder] ?? null) !== null);
    }

    private function slotCount(BracketSide $side, int $round): int
    {
        $winnerRounds = $this->winnerRounds();

        return match ($side) {
            BracketSide::Winners => 2 ** max(0, $winnerRounds - $round),
            BracketSide::Losers => 2 ** max(0, $winnerRounds - intdiv($round + 1, 2) - 1),
            default => 1,
        };
    }

    private function winnerRounds(): int
    {
        $rounds = array_map(static fn (BracketMatchViewData $match): int => $match->bracketRound, $this->bracketView()->inBracket(BracketSide::Winners));

        return $rounds === [] ? 0 : max($rounds);
    }

    private function columnTitle(BracketSide $side, int $round, int $last): string
    {
        return match ($side) {
            BracketSide::Winners => match ($this->winnerRounds() - $round) {
                0 => 'Final',
                1 => 'Semifinals',
                2 => 'Quarterfinals',
                default => 'Round '.$round,
            },
            BracketSide::Losers => match ($last - $round) {
                0 => 'Losers Final',
                1 => 'Losers Semifinals',
                default => 'Losers Round '.$round,
            },
            BracketSide::GrandFinal => $round === 1 ? 'Grand final' : 'Grand final reset',
            BracketSide::ThirdPlace => 'Battle for Third',
            BracketSide::Group => 'Round '.$round,
            BracketSide::Final => 'Final',
        };
    }

    /**
     * @return array{entryId: int, text: string, isSelf: bool, outcome: 'won'|'lost'|'drawn'|null}
     */
    private function cell(BracketViewData $view, int $entryId, int $otherId): array
    {
        if ($entryId === $otherId) {
            return ['entryId' => $otherId, 'text' => '-', 'isSelf' => true, 'outcome' => null];
        }

        $match = array_find($view->matches, static fn (BracketMatchViewData $candidate): bool => $candidate->bracket === BracketSide::Group && $candidate->hasEntry($entryId) && $candidate->hasEntry($otherId));

        if (! $match instanceof BracketMatchViewData) {
            return ['entryId' => $otherId, 'text' => '-', 'isSelf' => false, 'outcome' => null];
        }

        $own = $match->first->entryId === $entryId ? $match->first : $match->second;
        $theirs = $match->first->entryId === $entryId ? $match->second : $match->first;
        $score = $own->scoreThousandths === null || $theirs->scoreThousandths === null ? '' : ' '.$this->scoreText($own->scoreThousandths).'-'.$this->scoreText($theirs->scoreThousandths);

        return match (true) {
            $match->state === MatchState::Drawn => ['entryId' => $otherId, 'text' => 'Drew'.$score, 'isSelf' => false, 'outcome' => 'drawn'],
            $match->winnerEntryId === $entryId => ['entryId' => $otherId, 'text' => 'Won'.$score, 'isSelf' => false, 'outcome' => 'won'],
            $match->loserEntryId === $entryId => ['entryId' => $otherId, 'text' => 'Lost'.$score, 'isSelf' => false, 'outcome' => 'lost'],
            default => ['entryId' => $otherId, 'text' => '-', 'isSelf' => false, 'outcome' => null],
        };
    }
}
