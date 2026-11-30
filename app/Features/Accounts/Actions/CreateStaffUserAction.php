<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountRules;
use App\Features\Accounts\Support\PasswordGenerator;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Authorization\Role;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

#[RequiresAbility('accounts.create_staff')]
final readonly class CreateStaffUserAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ValidationFactory $validator,
        private PasswordGenerator $passwords,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
        private CredentialVault $vault,
    ) {}

    public function execute(ActorData $actor, NewStaffUserData $data): CreatedAccountData
    {
        $this->authorizer->authorize($actor, 'createStaff', User::class);

        if (! $data->role->isStaff()) {
            throw ValidationException::withMessages(['role' => ['A staff account needs a staff role.']]);
        }

        if ($data->role === Role::SuperAdmin) {
            $this->authorizer->authorize($actor, 'grantSuperAdmin', User::class);
        }

        $name = trim($data->name);
        $username = AccountRules::normalizeUsername($data->username);
        $email = AccountRules::normalizeEmail($data->email);

        $this->validator->make(
            ['name' => $name, 'username' => $username, 'email' => $email],
            ['name' => AccountRules::name(), 'username' => AccountRules::username(), 'email' => AccountRules::requiredEmail()],
        )->validate();

        $password = $this->passwords->generate();

        $user = $this->db->transaction(function () use ($actor, $data, $name, $username, $email, $password): User {
            $user = new User;
            $user->fill(['name' => $name, 'username' => $username, 'email' => $email, 'password' => $password]);
            $user->role = $data->role;
            $user->active = true;
            $user->must_change_password = true;
            $user->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountCreated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                after: ['username' => $username, 'role' => $data->role->value, 'active' => true],
            ));

            return $user;
        });

        $this->vault->put(CredentialKey::password($user->id), $actor, $user->username, $password);

        return new CreatedAccountData($user->id, $user->username, $password);
    }
}
