<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('accounts.reset_password')]
final readonly class ShowPasswordAction
{
    private const string ABILITY = 'resetPassword';

    public function __construct(
        private AccountAuthorizer $authorizer,
        private CredentialVault $vault,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, int $userId, string $panelId): ?VaultedCredentialData
    {
        $user = User::query()->findOrFail($userId);

        $this->authorizer->authorize($actor, self::ABILITY, $user);

        if ($actor->impersonatorId !== null) {
            $this->refuse($actor, $user);
        }

        $credential = $this->vault->read(CredentialKey::password($user->id));

        if (! $credential instanceof VaultedCredentialData) {
            return null;
        }

        if (! $credential->opensFor($actor, $panelId)) {
            $this->refuse($actor, $user);
        }

        $this->db->transaction(function () use ($actor, $user, $credential): void {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::CredentialViewed,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                after: ['kind' => CredentialKey::PASSWORD, 'username' => $user->username, 'issued_at' => $credential->issuedAt->toIso8601String()],
            ));
        });

        return $credential;
    }

    private function refuse(ActorData $actor, User $user): never
    {
        $this->authorizer->deny($actor, self::ABILITY, $user);

        throw new AuthorizationException;
    }
}
