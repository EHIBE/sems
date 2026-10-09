<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAuthorizer;
use App\Features\Accounts\Support\AccountPasswordIssuer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Authorization\Role;

#[RequiresAbility('accounts.reset_password')]
final readonly class ResetStaffPasswordAction
{
    public function __construct(
        private AccountAuthorizer $authorizer,
        private AccountPasswordIssuer $passwords,
    ) {}

    public function execute(ActorData $actor, AccountTargetData $data): CreatedAccountData
    {
        $user = User::query()->where('role', '!=', Role::Volunteer)->findOrFail($data->userId);

        $this->authorizer->authorize($actor, 'resetPassword', $user);

        return $this->passwords->issue($actor, $user, $data->reason);
    }
}
