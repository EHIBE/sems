<?php

declare(strict_types=1);

namespace App\Features\Settings\Tests\Support;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final class Actors
{
    public static function user(Role $role, int $id = 1): ActorData
    {
        return new ActorData(ActorKind::User, $id, $role, $role->label());
    }

    public static function judge(int $id = 9): ActorData
    {
        return new ActorData(ActorKind::Judge, $id, null, 'HYS-J03');
    }
}
