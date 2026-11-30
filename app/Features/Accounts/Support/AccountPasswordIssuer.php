<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Database\ConnectionInterface;

final readonly class AccountPasswordIssuer
{
    public function __construct(
        private PasswordGenerator $passwords,
        private AccountAccessRevoker $revoker,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
        private CredentialVault $vault,
    ) {}

    public function issue(ActorData $actor, User $user, ?string $reason): CreatedAccountData
    {
        $password = $this->passwords->generate();

        $this->db->transaction(function () use ($actor, $user, $reason, $password): void {
            $user->password = $password;
            $user->must_change_password = true;
            $user->save();

            $this->revoker->revoke($user);

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountPasswordReset,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                after: ['must_change_password' => true],
                reason: $reason,
            ));
        });

        $this->vault->put(CredentialKey::password($user->id), $actor, $user->username, $password);

        return new CreatedAccountData($user->id, $user->username, $password);
    }
}
