<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\DTOs\CoverageChangeData;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Policies\CoverageAccess;
use App\Features\Coverage\Support\CoverageScope;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(CoverageAccess::COVERAGE_ABILITY)]
final readonly class AssignCoverageAction
{
    public function __construct(
        private CoverageAccess $access,
        private CoverageScope $scope,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, CoverageChangeData $input): int
    {
        $this->access->authorizeManagement($actor, CoverageAccess::COVERAGE_ABILITY, AuditSubject::Round, null);

        if ($input->roundIds === [] || $input->staffIds === []) {
            throw CoverageValidationException::field('staff', 'Select at least one round and one staff member.');
        }

        $edition = $this->scope->edition();
        $this->scope->assertRoundsInCurrentEdition($input->roundIds);

        return $this->database->transaction(fn (): int => $this->assign($actor, $input, $edition->id));
    }

    private function assign(ActorData $actor, CoverageChangeData $input, int $editionId): int
    {
        $usable = PublicationStaff::query()
            ->whereKey($input->staffIds)
            ->where('edition_id', $editionId)
            ->where('is_active', true)
            ->count();

        if ($usable !== count($input->staffIds)) {
            throw CoverageValidationException::field('staff', 'Every selected staff member must be active in the current edition.');
        }

        $existing = [];

        foreach (CoverageAssignment::query()->whereIn('round_id', $input->roundIds)->get(['round_id', 'publication_staff_id']) as $assignment) {
            $existing[$assignment->round_id][] = $assignment->publication_staff_id;
        }

        $now = $this->clock->now();
        $rows = [];
        $added = [];

        foreach ($input->roundIds as $roundId) {
            foreach (array_diff($input->staffIds, $existing[$roundId] ?? []) as $staffId) {
                $rows[] = ['round_id' => $roundId, 'publication_staff_id' => $staffId, 'created_at' => $now, 'updated_at' => $now];
                $added[$roundId][] = $staffId;
            }
        }

        if ($rows === []) {
            return 0;
        }

        CoverageAssignment::query()->insertOrIgnore($rows);

        foreach ($added as $roundId => $staffIds) {
            $before = $existing[$roundId] ?? [];

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::CoverageAssigned,
                actor: $actor,
                subject: AuditSubject::Round,
                subjectId: $roundId,
                editionId: $editionId,
                before: ['staff_ids' => $before],
                after: ['staff_ids' => [...$before, ...$staffIds]],
            ));
        }

        return count($rows);
    }
}
