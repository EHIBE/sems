<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\DTOs\DeductionRowData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;

final readonly class EloquentDeliberationQuery implements DeliberationQuery
{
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
            ->get(['id', 'event_id', 'team_id', 'points_tenths', 'reason', 'recorded_by', 'created_at'])
            ->map(static fn (Deduction $deduction): DeductionRowData => new DeductionRowData(
                id: $deduction->id,
                eventId: $deduction->event_id,
                teamId: $deduction->team_id,
                pointsTenths: $deduction->points_tenths,
                reason: $deduction->reason,
                recordedBy: $deduction->recorded_by,
                recordedAt: $deduction->created_at,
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
}
