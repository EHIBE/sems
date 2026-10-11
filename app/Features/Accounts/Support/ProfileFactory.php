<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\DTOs\ProfileData;
use App\Features\Accounts\Models\User;
use App\Features\Directory\Contracts\DepartmentList;
use App\Shared\Authorization\ActorData;

final readonly class ProfileFactory
{
    public function __construct(private DepartmentList $departments) {}

    /**
     * @param  array<int, string>  $abilities
     */
    public function forUser(User $user, array $abilities): ProfileData
    {
        $actor = $user->toActorData();

        return new ProfileData(
            kind: $actor->kind,
            id: $actor->id,
            name: $actor->name,
            username: $user->username,
            role: $actor->role,
            department: $user->department_id === null ? null : $this->departments->find($user->department_id),
            mustChangePassword: $user->must_change_password,
            abilities: $abilities,
        );
    }

    /**
     * @param  array<int, string>  $abilities
     */
    public function forActor(ActorData $actor, array $abilities): ProfileData
    {
        return new ProfileData(
            kind: $actor->kind,
            id: $actor->id,
            name: $actor->name,
            username: null,
            role: $actor->role,
            department: null,
            mustChangePassword: false,
            abilities: $abilities,
        );
    }
}
