<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('accounts.impersonate')]
final readonly class StartImpersonationAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, AccountTargetData $data): void
    {
        $target = User::query()->withTrashed()->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'impersonate', $target);

        $this->db->transaction(fn () => $this->audit->execute(new AuditEntryData(
            action: AuditAction::AccountImpersonationStarted,
            actor: $actor,
            subject: AuditSubject::User,
            subjectId: $target->id,
            after: ['role' => $target->role->value],
        )));
    }
}
