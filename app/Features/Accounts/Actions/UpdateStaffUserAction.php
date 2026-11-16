<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\UpdateStaffUserData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAccessRevoker;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountRules;
use App\Features\Accounts\Support\SuperAdminGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Authorization\Role;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

#[RequiresAbility('accounts.create_staff')]
final readonly class UpdateStaffUserAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ValidationFactory $validator,
        private AccountAccessRevoker $revoker,
        private SuperAdminGuard $superAdmins,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, UpdateStaffUserData $data): void
    {
        $user = User::query()->where('role', '!=', Role::Volunteer)->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'update', $user);

        if (! $data->role->isStaff()) {
            throw ValidationException::withMessages(['role' => ['A staff account needs a staff role.']]);
        }

        $roleChanged = $data->role !== $user->role;

        if ($roleChanged && $actor->kind === ActorKind::User && $actor->id === $user->id) {
            $this->superAdmins->refuse($actor, $user, ForbiddenAccountOperationException::changingOwnRole());
        }

        if ($roleChanged && ($data->role === Role::SuperAdmin || $user->role === Role::SuperAdmin)) {
            $this->authorizer->authorize($actor, 'grantSuperAdmin', $user);
        }

        $name = trim($data->name);
        $email = AccountRules::normalizeEmail($data->email);

        $this->validator->make(
            ['name' => $name, 'email' => $email],
            ['name' => AccountRules::name(), 'email' => AccountRules::requiredEmail($user->id)],
        )->validate();

        $before = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value];
        $after = ['name' => $name, 'email' => $email, 'role' => $data->role->value];

        if ($before === $after) {
            return;
        }

        $this->superAdmins->auditRefusal($actor, $user, fn () => $this->db->transaction(function () use ($actor, $user, $data, $name, $email, $roleChanged, $before, $after): void {
            if ($roleChanged) {
                $this->superAdmins->assertAnotherActive($user);
            }

            $user->name = $name;
            $user->email = $email;
            $user->role = $data->role;
            $user->save();

            if ($roleChanged) {
                $this->revoker->revoke($user);
            }

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountUpdated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                before: $before,
                after: $after,
            ));
        }));
    }
}
