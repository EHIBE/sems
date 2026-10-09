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

#[RequiresAbility('accounts.deactivate')]
final readonly class ReactivateAccountAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, AccountTargetData $data): void
    {
        $user = User::query()->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'reactivate', $user);

        if ($user->active) {
            return;
        }

        $this->db->transaction(function () use ($actor, $user, $data): void {
            $user->active = true;
            $user->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountUpdated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                before: ['active' => false],
                after: ['active' => true],
                reason: $data->reason,
            ));
        });
    }
}
