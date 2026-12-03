<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\DTOs\DeductionData;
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

    public function assertWithinPoints(ActorData $actor, Deliberation $deliberation, DeductionData $data): void
    {
        $isCategory = $data->categoryId !== null;
        $scope = $isCategory ? 'categories' : 'events';
        $targetId = $data->categoryId ?? $data->eventId ?? 0;
        $official = $this->official($actor, $deliberation->edition_id);
        $points = $this->officialTenths($official)[$scope];

        if (! isset($points[$targetId][$data->teamId])) {
            throw $isCategory ? InvalidDeductionException::teamNotInCategory($targetId, $data->teamId) : InvalidDeductionException::teamNotRanked($targetId, $data->teamId);
        }

        $available = $points[$targetId][$data->teamId] - ($this->activeTenths($deliberation->id)[$scope][$targetId][$data->teamId] ?? 0);

        if ($data->pointsTenths > $available) {
            if (! $isCategory) {
                throw InvalidDeductionException::exceedsPoints(max(0, $available));
            }

            $names = $this->names($official);

            throw InvalidDeductionException::exceedsCategoryPoints($names['categories'][$targetId] ?? 'Category '.$targetId, $names['teams'][$data->teamId] ?? 'Team '.$data->teamId, $points[$targetId][$data->teamId], max(0, $available));
        }
    }

    /**
     * @return list<string> Each team and event, or team and category total, whose active deductions exceed its official raw points
     */
    public function breaches(ActorData $actor, Deliberation $deliberation): array
    {
        $official = $this->official($actor, $deliberation->edition_id);
        $points = $this->officialTenths($official);
        $names = $this->names($official);
        $breaches = [];

        foreach ($this->activeTenths($deliberation->id) as $scope => $byTarget) {
            foreach ($byTarget as $targetId => $byTeam) {
                foreach ($byTeam as $teamId => $deducted) {
                    if ($deducted > ($points[$scope][$targetId][$teamId] ?? 0)) {
                        $target = $scope === 'events' ? $names['events'][$targetId] ?? 'event '.$targetId : ($names['categories'][$targetId] ?? 'category '.$targetId).' total';
                        $breaches[] = ($names['teams'][$teamId] ?? 'Team '.$teamId).' in '.$target;
                    }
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
     * @return array{events: array<int, array<int, int>>, categories: array<int, array<int, int>>} Official raw points in tenths keyed by event id or category id, then team id
     */
    private function officialTenths(?StandingsData $official): array
    {
        $tenths = ['events' => [], 'categories' => []];

        foreach ($official->rows ?? [] as $row) {
            foreach ($row->lines as $line) {
                $tenths['events'][$line->eventId][$row->teamId] = ($tenths['events'][$line->eventId][$row->teamId] ?? 0) + $line->pointsTenths;
                $tenths['categories'][$line->categoryId][$row->teamId] = ($tenths['categories'][$line->categoryId][$row->teamId] ?? 0) + $line->pointsTenths;
            }
        }

        return $tenths;
    }

    /**
     * @return array{teams: array<int, string>, events: array<int, string>, categories: array<int, string>}
     */
    private function names(?StandingsData $official): array
    {
        $names = ['teams' => [], 'events' => [], 'categories' => []];
        $categoryNames = [];

        foreach ($official->events ?? [] as $event) {
            $categoryNames[$event->eventId] = $event->categoryName;
        }

        foreach ($official->rows ?? [] as $row) {
            $names['teams'][$row->teamId] = $row->teamCode;

            foreach ($row->lines as $line) {
                $names['events'][$line->eventId] = $line->eventName;
                $names['categories'][$line->categoryId] = $categoryNames[$line->eventId] ?? 'category '.$line->categoryId;
            }
        }

        return $names;
    }

    /**
     * @return array{events: array<int, array<int, int>>, categories: array<int, array<int, int>>} Active deducted tenths keyed by event id or category id, then team id
     */
    private function activeTenths(int $deliberationId): array
    {
        $tenths = ['events' => [], 'categories' => []];
        $deductions = Deduction::query()
            ->where('deliberation_id', $deliberationId)
            ->whereNull('removed_at')
            ->get(['event_id', 'category_id', 'team_id', 'points_tenths']);

        foreach ($deductions as $deduction) {
            [$scope, $targetId] = $deduction->category_id === null ? ['events', $deduction->event_id ?? 0] : ['categories', $deduction->category_id];
            $tenths[$scope][$targetId][$deduction->team_id] = ($tenths[$scope][$targetId][$deduction->team_id] ?? 0) + $deduction->points_tenths;
        }

        return $tenths;
    }
}
