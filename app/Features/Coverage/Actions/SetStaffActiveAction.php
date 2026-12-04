<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\DTOs\StaffData;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Policies\CoverageAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(CoverageAccess::STAFF_ABILITY)]
final readonly class SetStaffActiveAction
{
    public function __construct(
        private CoverageAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $staffId, bool $active): StaffData
    {
        $this->access->authorizeManagement($actor, CoverageAccess::STAFF_ABILITY, AuditSubject::PublicationStaff, $staffId);

        return $this->database->transaction(fn (): StaffData => $this->change($actor, $staffId, $active));
    }

    private function change(ActorData $actor, int $staffId, bool $active): StaffData
    {
        $staff = PublicationStaff::query()->lockForUpdate()->findOrFail($staffId);

        if ($staff->is_active === $active) {
            return $staff->toData();
        }

        $before = $staff->auditValues();
        $staff->is_active = $active;
        $staff->save();

        $this->audit->execute(new AuditEntryData(
            action: $active ? AuditAction::PublicationStaffReactivated : AuditAction::PublicationStaffDeactivated,
            actor: $actor,
            subject: AuditSubject::PublicationStaff,
            subjectId: $staff->id,
            editionId: $staff->edition_id,
            before: $before,
            after: $staff->auditValues(),
        ));

        return $staff->toData();
    }
}
