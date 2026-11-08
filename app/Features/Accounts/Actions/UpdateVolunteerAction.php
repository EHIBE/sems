<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\UpdateVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountRules;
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
final readonly class UpdateVolunteerAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private ValidationFactory $validator,
        private TeamList $teams,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, UpdateVolunteerData $data): void
    {
        $user = User::query()->where('role', Role::Volunteer)->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'update', $user);

        if ($data->teamId !== null && ! $this->teams->exists($data->teamId)) {
            throw ValidationException::withMessages(['team_id' => ['The selected team does not exist.']]);
        }

        $name = trim($data->name);
        $username = AccountRules::normalizeUsername($data->username);

        $this->validator->make(
            ['name' => $name, 'username' => $username],
            ['name' => AccountRules::name(), 'username' => AccountRules::username($user->id)],
        )->validate();

        $before = ['name' => $user->name, 'username' => $user->username, 'team_id' => $user->team_id];
        $after = ['name' => $name, 'username' => $username, 'team_id' => $data->teamId];

        if ($before === $after) {
            return;
        }

        $this->db->transaction(function () use ($actor, $user, $data, $name, $username, $before, $after): void {
            $user->name = $name;
            $user->username = $username;
            $user->team_id = $data->teamId;
            $user->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountUpdated,
                actor: $actor,
                subject: AuditSubject::User,
                subjectId: $user->id,
                before: $before,
                after: $after,
            ));
        });
    }
}
