<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\DTOs\CoverageChangeData;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Policies\CoverageAccess;
use App\Features\Coverage\Support\CoverageScope;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(CoverageAccess::COVERAGE_ABILITY)]
final readonly class UnassignCoverageAction
{
    public function __construct(
        private CoverageAccess $access,
        private CoverageScope $scope,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, CoverageChangeData $input): int
    {
        $this->access->authorizeManagement($actor, CoverageAccess::COVERAGE_ABILITY, AuditSubject::Round, null);

        if ($input->roundIds === [] || $input->staffIds === []) {
            throw CoverageValidationException::field('staff', 'Select at least one round and one staff member.');
        }

        $edition = $this->scope->edition();
        $this->scope->assertRoundsInCurrentEdition($input->roundIds);

        return $this->database->transaction(fn (): int => $this->unassign($actor, $input, $edition->id));
    }

    private function unassign(ActorData $actor, CoverageChangeData $input, int $editionId): int
    {
        $existing = [];
        $removed = [];

        $assignments = CoverageAssignment::query()
            ->whereIn('round_id', $input->roundIds)
            ->lockForUpdate()
            ->get(['id', 'round_id', 'publication_staff_id']);

        foreach ($assignments as $assignment) {
            $existing[$assignment->round_id][] = $assignment->publication_staff_id;

            if (in_array($assignment->publication_staff_id, $input->staffIds, true)) {
                $removed[$assignment->round_id][] = $assignment->publication_staff_id;
            }
        }

        if ($removed === []) {
            return 0;
        }

        CoverageAssignment::query()
            ->whereIn('round_id', array_keys($removed))
            ->whereIn('publication_staff_id', $input->staffIds)
            ->delete();

        foreach ($removed as $roundId => $staffIds) {
            $before = $existing[$roundId];

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::CoverageUnassigned,
                actor: $actor,
                subject: AuditSubject::Round,
                subjectId: $roundId,
                editionId: $editionId,
                before: ['staff_ids' => $before],
                after: ['staff_ids' => array_values(array_diff($before, $staffIds))],
            ));
        }

        return array_sum(array_map(count(...), $removed));
    }
}
