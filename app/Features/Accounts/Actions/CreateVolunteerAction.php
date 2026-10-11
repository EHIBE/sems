<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountRules;
use App\Features\Accounts\Support\PasswordGenerator;
use App\Features\Directory\Contracts\DepartmentList;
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

#[RequiresAbility('accounts.manage_volunteer')]
final readonly class CreateVolunteerAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ValidationFactory $validator,
        private DepartmentList $departments,
        private PasswordGenerator $passwords,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, NewVolunteerData $data): CreatedAccountData
    {
        $this->authorizer->authorize($actor, 'createVolunteer', User::class);

        if ($data->departmentId !== null && ! $this->departments->exists($data->departmentId)) {
            throw ValidationException::withMessages(['department_id' => ['The selected department does not exist.']]);
        }

        $name = trim($data->name);
        $username = AccountRules::normalizeUsername($data->username);
        $email = $data->email === null || trim($data->email) === '' ? null : AccountRules::normalizeEmail($data->email);

        $this->validator->make(
            ['name' => $name, 'username' => $username, 'email' => $email],
            ['name' => AccountRules::name(), 'username' => AccountRules::username(), 'email' => AccountRules::optionalEmail()],
        )->validate();

        $password = $this->passwords->generate();

        $user = $this->db->transaction(function () use ($actor, $data, $name, $username, $email, $password): User {
            $user = new User;
            $user->fill(['name' => $name, 'username' => $username, 'email' => $email, 'password' => $password]);
            $user->role = Role::Volunteer;
            $user->department_id = $data->departmentId;
            $user->active = true;
            $user->must_change_password = true;
            $user->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountCreated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                after: [
                    'username' => $username,
                    'role' => Role::Volunteer->value,
                    'department_id' => $data->departmentId,
                    'active' => true,
                ],
            ));

            return $user;
        });

        return new CreatedAccountData($user->id, $user->username, $password);
    }
}
