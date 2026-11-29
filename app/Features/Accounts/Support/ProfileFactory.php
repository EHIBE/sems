<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\DTOs\ProfileData;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;

final readonly class ProfileFactory
{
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
            mustChangePassword: false,
            abilities: $abilities,
        );
    }
}
