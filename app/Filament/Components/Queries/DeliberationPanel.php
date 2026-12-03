<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\DeductionRowData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\AwardPlaces;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final readonly class DeliberationPanel
{
    public const string PROJECTED_BAND = 'Deliberation in progress, deductions not yet official';

    public function __construct(
        private DeliberationQuery $deliberations,
        private DeliberationRules $rules,
        private ActorLookup $actors,
        private EventCatalog $events,
        private StandingsQuery $standings,
    ) {}

    public static function allows(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('deliberate', StandingSnapshot::class);
    }

    public static function allowsAwardWinners(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('assignAwardWinner', StandingSnapshot::class);
    }

    public function of(int $editionId): DeliberationData
    {
        return $this->deliberations->forEdition($editionId);
    }

    public function summary(DeliberationData $deliberation): string
    {
        if ($deliberation->isFinalized()) {
            return 'Finalized by '.$this->who($deliberation->finalizedBy).' on '.$this->time($deliberation->finalizedAt).'. Every deduction and addition is locked and counts in the official and released standings.';
        }

        if ($deliberation->isDeliberating()) {
            $count = count($deliberation->deductions);

            return 'Started by '.$this->who($deliberation->startedBy).' on '.$this->time($deliberation->startedAt).'. '
                .$count.($count === 1 ? ' deduction counts' : ' deductions count').' in the projected standings only until COA finalizes.';
        }

        return 'COA starts the final deliberation once every scored event is locked. Deductions are recorded only while it is in progress.';
    }

    public function startBlocker(int $editionId): ?string
    {
        try {
            $this->rules->assertActiveEdition($editionId);
            $this->rules->assertEveryEventLocked($editionId);
        } catch (DeliberationStateException $deliberationStateException) {
            return $deliberationStateException->getMessage();
        }

        return null;
    }

    /**
     * @return list<string> One line per active deduction: team, event or category total, points and reason
     */
    public function lines(DeliberationData $deliberation): array
    {
        $names = $this->names($deliberation->editionId);

        return array_map(
            static fn (DeductionRowData $deduction): string => ($names['teams'][$deduction->teamId] ?? 'Team '.$deduction->teamId).', '
                .($deduction->categoryId === null
                    ? $names['events'][$deduction->eventId ?? 0] ?? 'Event '.$deduction->eventId
                    : ($names['categories'][$deduction->categoryId] ?? 'Category '.$deduction->categoryId).' total').': less '
                .PointsText::fromTenths($deduction->pointsTenths).'. '.$deduction->reason,
            $deliberation->deductions,
        );
    }

    /**
     * @return list<string> One line per active addition: team, title, day and points
     */
    public function additionLines(int $editionId): array
    {
        $teams = $this->names($editionId)['teams'];

        return array_values(Addition::query()
            ->where('edition_id', $editionId)
            ->whereNull('removed_at')
            ->orderBy('awarded_on')
            ->orderBy('id')
            ->get(['team_id', 'title', 'awarded_on', 'points_tenths'])
            ->map(static fn (Addition $addition): string => ($teams[$addition->team_id] ?? 'Team '.$addition->team_id).', '.$addition->title.' on '
                .$addition->awarded_on->toDateString().': +'.PointsText::fromTenths($addition->points_tenths))
            ->all());
    }

    /**
     * @return list<string> One line per open award: event, title and its winner, or that it has none yet
     */
    public function awardLines(int $editionId): array
    {
        return array_values($this->awardChoices($editionId));
    }

    /**
     * @return array<int, string> Each open award of the edition keyed by its id, with its event, points and winner
     */
    public function awardChoices(int $editionId, bool $withoutWinnerOnly = false): array
    {
        $names = $this->names($editionId);
        $events = array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], $this->events->forEdition($editionId)), 1, 0);
        $awards = Award::query()
            ->where('edition_id', $editionId)
            ->whereNull('archived_at')
            ->with(['activeWinner:id,award_id,team_id,winner_names', 'places:id,award_id,place,points_tenths'])
            ->withCount(['winners as placed_count' => static fn (Builder $query): Builder => $query->whereNull('removed_at')])
            ->orderBy('event_id')
            ->orderBy('title')
            ->get(['id', 'event_id', 'title', 'points_tenths']);
        $choices = [];

        foreach ($awards as $award) {
            $winner = $award->activeWinner;

            if ($withoutWinnerOnly && $this->intCount($award->getAttribute('placed_count')) >= $award->placeCount()) {
                continue;
            }

            $choices[$award->id] = ($award->event_id === null ? 'Whole edition' : ($events[$award->event_id] ?? 'Event '.$award->event_id)).': '.$award->title
                .($award->points_tenths > 0 ? ' (+'.PointsText::fromTenths($award->points_tenths).')' : '').', '
                .($winner instanceof AwardWinner ? implode(', ', [$names['teams'][$winner->team_id] ?? 'Team '.$winner->team_id, ...$winner->names()]) : 'no winner yet');
        }

        return $choices;
    }

    /**
     * @return array<int, string> Team codes keyed by team id: the teams with a place in the official result of the award's event
     */
    public function eligibleTeams(int $editionId, mixed $awardId): array
    {
        $award = is_numeric($awardId) ? Award::query()->where('edition_id', $editionId)->whereKey((int) $awardId)->first(['id', 'event_id']) : null;
        $teams = [];

        if (! $award instanceof Award) {
            return $teams;
        }

        $official = $this->standings->latest($editionId, StandingView::Official);

        foreach ($official->rows ?? [] as $row) {
            if ($award->event_id === null) {
                $teams[$row->teamId] = $row->teamCode;

                continue;
            }

            foreach ($row->lines as $line) {
                if ($line->eventId === $award->event_id && $line->displayedRank !== null) {
                    $teams[$row->teamId] = $row->teamCode;
                }
            }
        }

        asort($teams);

        return $teams;
    }

    /**
     * @return array<int, string> The places of the award still open, keyed by place, with their points
     */
    public function placeChoices(int $editionId, mixed $awardId): array
    {
        $award = is_numeric($awardId) ? Award::query()->where('edition_id', $editionId)->whereKey((int) $awardId)->with('places:id,award_id,place,points_tenths')->first(['id', 'points_tenths']) : null;

        if (! $award instanceof Award) {
            return [];
        }

        $taken = AwardWinner::query()->where('award_id', $award->id)->whereNull('removed_at')->pluck('place')->all();
        $choices = [];

        for ($place = 1; $place <= $award->placeCount(); $place++) {
            if (! in_array($place, $taken, true)) {
                $choices[$place] = AwardPlaces::ordinal($place).' place, '.PointsText::fromTenths($award->pointsForPlace($place) ?? 0).' points';
            }
        }

        return $choices;
    }

    private function intCount(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @return array<int, string> Each active award winner keyed by its id, as a choice for removal
     */
    public function winnerChoices(int $editionId): array
    {
        $lines = $this->awardChoices($editionId);
        $choices = [];

        foreach (AwardWinner::query()->whereIn('award_id', array_keys($lines))->whereNull('removed_at')->get(['id', 'award_id']) as $winner) {
            $choices[$winner->id] = $lines[$winner->award_id];
        }

        return $choices;
    }

    /**
     * @return array<int, string> Each active deduction keyed by its id, as a choice for removal
     */
    public function options(DeliberationData $deliberation): array
    {
        $lines = $this->lines($deliberation);
        $options = [];

        foreach ($deliberation->deductions as $index => $deduction) {
            $options[$deduction->id] = $lines[$index];
        }

        return $options;
    }

    /**
     * @return array{teams: array<int, string>, events: array<int, string>, categories: array<int, string>}
     */
    public function names(int $editionId): array
    {
        $events = array_values(array_filter($this->events->forEdition($editionId), static fn (EventData $event): bool => $event->countsTowardStandings()));
        $names = ['teams' => [], 'events' => [], 'categories' => []];

        foreach ($events as $event) {
            $names['events'][$event->id] = $event->name;
            $names['categories'][$event->categoryId] = $event->categoryName;
        }

        foreach ($this->events->entriesForEvents(array_keys($names['events'])) as $entries) {
            foreach ($entries as $entry) {
                $names['teams'][$entry->teamId] = $entry->teamCode;
            }
        }

        asort($names['events']);
        asort($names['teams']);
        asort($names['categories']);

        return $names;
    }

    private function who(?int $userId): string
    {
        $actor = $userId === null ? null : $this->actors->find($userId);

        return $actor instanceof ActorData ? $actor->name : 'a former account';
    }

    private function time(?CarbonImmutable $moment): string
    {
        return $moment instanceof CarbonImmutable ? $moment->setTimezone(DisplayTimezone::name())->format('j M Y, H:i').' Manila time' : 'an unknown time';
    }
}
