<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models\Queries;

use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\DTOs\RoundCoverageData;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Enums\StaffRole;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\RoundEditorialStatus;

final readonly class EloquentCoverageBoard implements CoverageBoard
{
    public function forRounds(array $roundIds): array
    {
        if ($roundIds === []) {
            return [];
        }

        $writers = [];
        $photojournalists = [];
        $staffIds = [];

        $assignments = CoverageAssignment::query()
            ->join('publication_staff', 'publication_staff.id', '=', 'coverage_assignments.publication_staff_id')
            ->whereIn('coverage_assignments.round_id', $roundIds)
            ->orderBy('publication_staff.name')
            ->get(['coverage_assignments.round_id', 'coverage_assignments.publication_staff_id', 'publication_staff.name', 'publication_staff.role']);

        foreach ($assignments as $assignment) {
            $roundId = $assignment->round_id;
            $role = StaffRole::from(is_string($assignment->getAttribute('role')) ? $assignment->getAttribute('role') : '');
            $name = is_string($assignment->getAttribute('name')) ? $assignment->getAttribute('name') : '';
            $staffIds[$roundId][] = $assignment->publication_staff_id;

            if ($role === StaffRole::Writer) {
                $writers[$roundId][] = $name;
            } else {
                $photojournalists[$roundId][] = $name;
            }
        }

        $statuses = RoundEditorialStatus::query()->whereIn('round_id', $roundIds)->get()->keyBy('round_id');
        $board = [];

        foreach ($roundIds as $roundId) {
            $status = $statuses->get($roundId);

            $board[$roundId] = new RoundCoverageData(
                roundId: $roundId,
                writers: $writers[$roundId] ?? [],
                photojournalists: $photojournalists[$roundId] ?? [],
                staffIds: $staffIds[$roundId] ?? [],
                status: $status instanceof RoundEditorialStatus ? $status->status : EditorialStatus::Pending,
                postUrl: $status instanceof RoundEditorialStatus ? $status->post_url : null,
            );
        }

        return $board;
    }
}
