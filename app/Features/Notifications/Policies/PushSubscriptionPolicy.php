<?php

declare(strict_types=1);

namespace App\Features\Notifications\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final class PushSubscriptionPolicy
{
    public function manage(Actor|ActorData $actor): bool
    {
        $data = $actor instanceof Actor ? $actor->toActorData() : $actor;

        return $data->hasRole(Role::Volunteer) && $data->id !== null;
    }
}
