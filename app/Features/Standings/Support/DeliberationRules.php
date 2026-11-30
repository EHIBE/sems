<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use App\Shared\Authorization\ActorData;

final readonly class DeliberationRules
{
    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $catalog,
        private RecomputeStandingsAction $recompute,
    ) {}

    public function assertActiveEdition(int $editionId): void
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData || $edition->status !== EditionStatus::Active) {
            throw DeliberationStateException::editionNotActive($editionId);
        }
    }

    public function assertEveryEventLocked(int $editionId): void
    {
        $scored = array_values(array_filter($this->catalog->forEdition($editionId), static fn (EventData $event): bool => $event->countsTowardStandings()));

        if ($scored === []) {
            throw DeliberationStateException::noScoredEvents($editionId);
        }

        usort($scored, static fn (EventData $left, EventData $right): int => [$left->name, $left->id] <=> [$right->name, $right->id]);

        foreach ($scored as $event) {
            if (! $event->isLocked()) {
                throw DeliberationStateException::eventNotLocked($event->id, $event->name);
            }
        }
    }

    public function openDeliberation(int $editionId): Deliberation
    {
        $deliberation = Deliberation::lockedFor($editionId);

        if (! $deliberation instanceof Deliberation) {
            throw DeliberationStateException::notStarted($editionId);
        }

        if (! $deliberation->status->canChangeDeductions()) {
            throw DeliberationStateException::finalized($editionId);
        }

        return $deliberation;
    }

    public function reason(string $reason, int $minimum, int $maximum): string
    {
        $trimmed = trim($reason);
        $length = mb_strlen($trimmed);

        if ($length < $minimum) {
            throw InvalidDeductionException::reasonTooShort($minimum);
        }

        if ($length > $maximum) {
            throw InvalidDeductionException::reasonTooLong($maximum);
        }

        return $trimmed;
    }

    public function assertWithinPoints(ActorData $actor, Deliberation $deliberation, int $eventId, int $teamId, int $addedTenths): void
    {
        $official = $this->official($actor, $deliberation->edition_id);
        $points = $this->tenthsByEventAndTeam($official);

        if (! isset($points[$eventId][$teamId])) {
            throw InvalidDeductionException::teamNotRanked($eventId, $teamId);
        }

        $available = $points[$eventId][$teamId] - ($this->activeTenths($deliberation->id)[$eventId][$teamId] ?? 0);

        if ($addedTenths > $available) {
            throw InvalidDeductionException::exceedsPoints(max(0, $available));
        }
    }

    /**
     * @return list<string> Each team and event whose active deductions exceed its official points
     */
    public function breaches(ActorData $actor, Deliberation $deliberation): array
    {
        $official = $this->official($actor, $deliberation->edition_id);
        $points = $this->tenthsByEventAndTeam($official);
        $names = $this->names($official);
        $breaches = [];

        foreach ($this->activeTenths($deliberation->id) as $eventId => $byTeam) {
            foreach ($byTeam as $teamId => $deducted) {
                if ($deducted > ($points[$eventId][$teamId] ?? 0)) {
                    $breaches[] = ($names['teams'][$teamId] ?? 'Team '.$teamId).' in '.($names['events'][$eventId] ?? 'event '.$eventId);
                }
            }
        }

        return $breaches;
    }

    public function official(ActorData $actor, int $editionId): ?StandingsData
    {
        return $this->recompute->execute($actor, $editionId, StandingView::Official)[0] ?? null;
    }

    /**
     * @return array<int, array<int, int>> Official raw points in tenths keyed by event id, then team id
     */
    private function tenthsByEventAndTeam(?StandingsData $official): array
    {
        $tenths = [];

        foreach ($official->rows ?? [] as $row) {
            foreach ($row->lines as $line) {
                $tenths[$line->eventId][$row->teamId] = ($tenths[$line->eventId][$row->teamId] ?? 0) + $line->pointsTenths;
            }
        }

        return $tenths;
    }

    /**
     * @return array{teams: array<int, string>, events: array<int, string>}
     */
    private function names(?StandingsData $official): array
    {
        $names = ['teams' => [], 'events' => []];

        foreach ($official->rows ?? [] as $row) {
            $names['teams'][$row->teamId] = $row->teamCode;

            foreach ($row->lines as $line) {
                $names['events'][$line->eventId] = $line->eventName;
            }
        }

        return $names;
    }

    /**
     * @return array<int, array<int, int>> Active deducted tenths keyed by event id, then team id
     */
    private function activeTenths(int $deliberationId): array
    {
        $tenths = [];
        $deductions = Deduction::query()
            ->where('deliberation_id', $deliberationId)
            ->whereNull('removed_at')
            ->get(['event_id', 'team_id', 'points_tenths']);

        foreach ($deductions as $deduction) {
            $tenths[$deduction->event_id][$deduction->team_id] = ($tenths[$deduction->event_id][$deduction->team_id] ?? 0) + $deduction->points_tenths;
        }

        return $tenths;
    }
}
