<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\DTOs\DeductionRowData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final readonly class DeliberationPanel
{
    public const string PROJECTED_BAND = 'Deliberation in progress, deductions not yet official';

    public function __construct(
        private DeliberationQuery $deliberations,
        private DeliberationRules $rules,
        private ActorLookup $actors,
        private EventCatalog $events,
    ) {}

    public static function allows(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('deliberate', StandingSnapshot::class);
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
     * @return list<string> One line per active deduction: team, event, points and reason
     */
    public function lines(DeliberationData $deliberation): array
    {
        $names = $this->names($deliberation->editionId);

        return array_map(
            static fn (DeductionRowData $deduction): string => ($names['teams'][$deduction->teamId] ?? 'Team '.$deduction->teamId).', '
                .($names['events'][$deduction->eventId] ?? 'Event '.$deduction->eventId).': less '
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

        return Addition::query()
            ->where('edition_id', $editionId)
            ->whereNull('removed_at')
            ->orderBy('awarded_on')
            ->orderBy('id')
            ->get(['team_id', 'title', 'awarded_on', 'points_tenths'])
            ->map(static fn (Addition $addition): string => ($teams[$addition->team_id] ?? 'Team '.$addition->team_id).', '.$addition->title.' on '
                .$addition->awarded_on->toDateString().': +'.PointsText::fromTenths($addition->points_tenths))
            ->values()
            ->all();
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
     * @return array{teams: array<int, string>, events: array<int, string>}
     */
    public function names(int $editionId): array
    {
        $events = array_values(array_filter($this->events->forEdition($editionId), static fn (EventData $event): bool => $event->isScored));
        $names = ['teams' => [], 'events' => []];

        foreach ($events as $event) {
            $names['events'][$event->id] = $event->name;
        }

        foreach ($this->events->entriesForEvents(array_keys($names['events'])) as $entries) {
            foreach ($entries as $entry) {
                $names['teams'][$entry->teamId] = $entry->teamCode;
            }
        }

        asort($names['events']);
        asort($names['teams']);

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
