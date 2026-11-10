<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountRules;
use App\Features\Accounts\Support\PasswordGenerator;
use App\Features\Directory\Contracts\TeamList;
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
        private TeamList $teams,
        private PasswordGenerator $passwords,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, NewVolunteerData $data): CreatedAccountData
    {
        $this->authorizer->authorize($actor, 'createVolunteer', User::class);

        if ($data->teamId !== null && ! $this->teams->exists($data->teamId)) {
            throw ValidationException::withMessages(['team_id' => ['The selected team does not exist.']]);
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
            $user->team_id = $data->teamId;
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
                    'team_id' => $data->teamId,
                    'active' => true,
                ],
            ));

            return $user;
        });

        return new CreatedAccountData($user->id, $user->username, $password);
    }
}
