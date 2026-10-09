<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Models\Department;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class DeleteDepartmentAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $departmentId): void
    {
        $this->access->authorizeManagement($actor, AuditSubject::Department, $departmentId);

        try {
            $this->database->transaction(function () use ($actor, $departmentId): void {
                $this->delete($actor, $departmentId);
            });
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw RecordInUseException::for('department', $queryException);
        }
    }

    private function delete(ActorData $actor, int $departmentId): void
    {
        $department = Department::query()->lockForUpdate()->findOrFail($departmentId);
        /** @var array<string, mixed> $before */
        $before = Arr::except($department->getAttributes(), ['id', 'created_at', 'updated_at', 'deleted_at']);

        $department->forceDelete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Department,
            subjectId: $departmentId,
            before: $before,
        ));
    }
}
