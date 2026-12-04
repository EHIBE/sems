<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\DTOs\SaveStaffData;
use App\Features\Coverage\DTOs\StaffData;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Policies\CoverageAccess;
use App\Features\Coverage\Support\CoverageScope;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(CoverageAccess::STAFF_ABILITY)]
final readonly class SaveStaffAction
{
    private const int NAME_MIN = 2;

    private const int NAME_MAX = 80;

    public function __construct(
        private CoverageAccess $access,
        private CoverageScope $scope,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SaveStaffData $input): StaffData
    {
        $this->access->authorizeManagement($actor, CoverageAccess::STAFF_ABILITY, AuditSubject::PublicationStaff, $input->id);

        $name = trim($input->name);
        $length = mb_strlen($name);

        if ($length < self::NAME_MIN || $length > self::NAME_MAX) {
            throw CoverageValidationException::field('name', 'The name must be 2 to 80 characters.');
        }

        try {
            return $this->database->transaction(fn (): StaffData => $this->save($actor, $input, $name));
        } catch (UniqueConstraintViolationException) {
            throw CoverageValidationException::field('name', 'A staff member with this name and role already exists in this edition.');
        }
    }

    private function save(ActorData $actor, SaveStaffData $input, string $name): StaffData
    {
        $staff = $input->id === null
            ? new PublicationStaff(['edition_id' => $this->scope->edition()->id, 'is_active' => true])
            : PublicationStaff::query()->lockForUpdate()->findOrFail($input->id);

        $before = $input->id === null ? null : $staff->auditValues();
        $staff->fill(['name' => $name, 'role' => $input->role]);

        if ($input->id !== null && ! $staff->isDirty()) {
            return $staff->toData();
        }

        $staff->save();

        $this->audit->execute(new AuditEntryData(
            action: $input->id === null ? AuditAction::PublicationStaffCreated : AuditAction::PublicationStaffUpdated,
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
