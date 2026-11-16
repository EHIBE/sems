<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;

final class Users
{
    public static function with(Role $role): Authenticatable
    {
        return match ($role) {
            Role::SuperAdmin => UserFactory::new()->superAdmin()->createOne(),
            Role::Admin => UserFactory::new()->admin()->createOne(),
            Role::Organizer => UserFactory::new()->organizer()->createOne(),
            Role::Tabulator => UserFactory::new()->tabulator()->createOne(),
            Role::Publication => UserFactory::new()->publication()->createOne(),
            Role::Volunteer => UserFactory::new()->volunteer()->createOne(),
        };
    }

    public static function actor(Role $role): ActorData
    {
        $user = UserFactory::new()->state(['role' => $role])->createOne();

        return new ActorData(ActorKind::User, $user->id, $role, $user->name);
    }

    public static function judge(int $id = 9): ActorData
    {
        return new ActorData(ActorKind::Judge, $id, null, 'HYS-J03');
    }
}
