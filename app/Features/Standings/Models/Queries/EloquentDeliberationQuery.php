<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\DeductionRowData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Support\AwardPlaces;

final readonly class EloquentDeliberationQuery implements DeliberationQuery
{
    public function __construct(private EventCatalog $events) {}

    public function forEdition(int $editionId): DeliberationData
    {
        $deliberation = Deliberation::query()->where('edition_id', $editionId)->first();

        if (! $deliberation instanceof Deliberation) {
            return new DeliberationData($editionId, DeliberationStatus::NotStarted);
        }

        $deductions = Deduction::query()
            ->where('deliberation_id', $deliberation->id)
            ->whereNull('removed_at')
            ->orderBy('id')
            ->get(['id', 'event_id', 'category_id', 'team_id', 'points_tenths', 'reason', 'recorded_by', 'created_at'])
            ->map(static fn (Deduction $deduction): DeductionRowData => new DeductionRowData(
                id: $deduction->id,
                eventId: $deduction->event_id,
                teamId: $deduction->team_id,
                pointsTenths: $deduction->points_tenths,
                reason: $deduction->reason,
                recordedBy: $deduction->recorded_by,
                recordedAt: $deduction->created_at,
                categoryId: $deduction->category_id,
            ))
            ->all();

        return new DeliberationData(
            editionId: $editionId,
            status: $deliberation->status,
            startedAt: $deliberation->started_at,
            startedBy: $deliberation->started_by,
            finalizedAt: $deliberation->finalized_at,
            finalizedBy: $deliberation->finalized_by,
            deductions: array_values($deductions),
        );
    }

    public function finalizedAwardees(int $editionId): array
    {
        if (! Deliberation::query()->where('edition_id', $editionId)->where('status', DeliberationStatus::Finalized)->exists()) {
            return [];
        }

        $eventNames = array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], $this->events->forEdition($editionId)), 1, 0);

        return array_values(AwardWinner::query()
            ->whereIn('award_id', Award::query()->select('id')->where('edition_id', $editionId)->whereNull('archived_at'))
            ->whereNull('removed_at')
            ->with(['award:id,title,event_id,points_tenths', 'award.places:id,award_id,place,points_tenths'])
            ->orderByDesc('awarded_on')
            ->orderByDesc('id')
            ->get(['id', 'award_id', 'team_id', 'place', 'winner_names', 'awarded_on'])
            ->map(static fn (AwardWinner $winner): AwardeeData => new AwardeeData(
                awardTitle: $winner->award->placeCount() > 1 ? $winner->award->title.' - '.AwardPlaces::ordinal($winner->place).' place' : $winner->award->title,
                eventName: $winner->award->event_id === null ? '' : ($eventNames[$winner->award->event_id] ?? ''),
                teamId: $winner->team_id,
                winnerNames: $winner->names(),
                pointsTenths: $winner->award->pointsForPlace($winner->place) ?? 0,
                awardedOn: $winner->awarded_on->toDateString(),
            ))
            ->all());
    }
}
