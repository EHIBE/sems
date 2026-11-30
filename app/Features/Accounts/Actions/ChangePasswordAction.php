<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAccessRevoker;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

#[RequiresAbility('accounts.change_password')]
final readonly class ChangePasswordAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private Hasher $hasher,
        private ValidationFactory $validator,
        private AccountAccessRevoker $revoker,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
        private CredentialVault $vault,
    ) {}

    public function execute(ActorData $actor, ChangePasswordData $data): void
    {
        if ($actor->kind !== ActorKind::User || $actor->id === null) {
            throw new AuthorizationException;
        }

        $user = User::query()->findOrFail($actor->id);

        $this->authorizer->authorize($actor, 'changePassword', $user);

        if (! $this->hasher->check($data->currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['The current password is incorrect.']]);
        }

        $this->validator->make(
            ['password' => $data->newPassword],
            ['password' => ['required', 'string', 'max:255', Password::default()]],
        )->validate();

        if ($this->hasher->check($data->newPassword, $user->password)) {
            throw ValidationException::withMessages(['password' => ['The new password must be different from the current password.']]);
        }

        $this->db->transaction(function () use ($actor, $user, $data): void {
            $mustChange = $user->must_change_password;

            $user->password = $data->newPassword;
            $user->must_change_password = false;
            $user->save();

            $this->revoker->revoke($user, endSessions: false, keepTokenId: $data->keepTokenId);
            if ($data->keepSessionId !== null) {
                $this->revoker->endOtherSessions($user, $data->keepSessionId);
            }

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountUpdated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                before: ['must_change_password' => $mustChange],
                after: ['password_changed' => true, 'must_change_password' => false],
            ));
        });

        $this->vault->forget(CredentialKey::password($user->id));
    }
}
