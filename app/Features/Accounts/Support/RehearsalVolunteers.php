<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class RehearsalVolunteers
{
    public function __construct(
        private PasswordGenerator $passwords,
        private AuditRecorder $audit,
        private CredentialVault $vault,
    ) {}

    /**
     * The caller has already authorized the rehearsal copy.
     *
     * @return list<int>
     */
    public function create(ActorData $issuer, int $editionId, int $count): array
    {
        $ids = [];

        for ($number = 1; $number <= $count; $number++) {
            $username = sprintf('rehearsal.e%d.v%02d', $editionId, $number);
            $password = $this->passwords->generate();

            $user = new User;
            $user->fill(['name' => 'Rehearsal Volunteer '.$number, 'username' => $username, 'email' => null, 'password' => $password]);
            $user->role = Role::Volunteer;
            $user->active = true;
            $user->must_change_password = true;
            $user->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::AccountCreated,
                actor: $issuer,
                subject: AuditSubject::User,
                subjectId: $user->id,
                editionId: $editionId,
                after: ['username' => $username, 'role' => Role::Volunteer->value, 'active' => true, 'rehearsal' => true],
            ));

            $this->vault->put(CredentialKey::password($user->id), $issuer, $username, $password);
            $ids[] = $user->id;
        }

        return $ids;
    }
}
