<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAccessRevoker;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\SuperAdminGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('accounts.deactivate')]
final readonly class DeactivateAccountAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private AccountAccessRevoker $revoker,
        private SuperAdminGuard $superAdmins,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, AccountTargetData $data): void
    {
        $user = User::query()->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'deactivate', $user);

        if ($actor->kind === ActorKind::User && $actor->id === $user->id) {
            $this->superAdmins->refuse($actor, $user, ForbiddenAccountOperationException::deactivatingOwnAccount());
        }

        if (! $user->active) {
            return;
        }

        $this->superAdmins->auditRefusal($actor, $user, fn () => $this->db->transaction(function () use ($actor, $user, $data): void {
            $this->superAdmins->assertAnotherActive($user);

            $user->active = false;
            $user->save();

            $this->revoker->revoke($user);

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountDeactivated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                before: ['active' => true],
                after: ['active' => false],
                reason: $data->reason,
            ));
        }));
    }
}
