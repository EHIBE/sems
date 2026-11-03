<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Directory\DTOs\SaveDepartmentData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class SaveDepartmentAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private DirectoryChangeFollowUp $followUp,
    ) {}

    public function execute(ActorData $actor, SaveDepartmentData $input): DepartmentData
    {
        $this->access->authorizeManagement($actor, AuditSubject::Department, $input->id);

        try {
            return $this->database->transaction(fn (): DepartmentData => $this->save($actor, $input));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateRecordException::for('department', 'code', $uniqueConstraintViolationException);
        }
    }

    private function save(ActorData $actor, SaveDepartmentData $input): DepartmentData
    {
        $department = $input->id === null
            ? new Department
            : Department::query()->lockForUpdate()->findOrFail($input->id);

        $original = $department->getAttributes();

        $department->fill([
            'code' => $input->code,
            'name' => $input->name,
            'team_name' => $input->teamName,
            'color_fill' => $input->colorFill,
            'color_text' => $input->colorText,
            'color_outline' => $input->colorOutline,
        ]);

        $changes = $department->getDirty();

        if ($changes === []) {
            return $department->toData();
        }

        $department->save();

        /** @var array<string, mixed> $before */
        $before = Arr::only($original, array_keys($changes));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Department,
            subjectId: $department->id,
            before: $input->id === null ? null : $before,
            after: $changes,
        ));

        if ($input->id !== null) {
            $this->followUp->afterDepartmentChange();
        }

        return $department->toData();
    }
}
