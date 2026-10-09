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
            Role::JpgAdmin => UserFactory::new()->jpgAdmin()->createOne(),
            Role::SsgOfficer => UserFactory::new()->ssgOfficer()->createOne(),
            Role::CoaMember => UserFactory::new()->coaMember()->createOne(),
            Role::TvpStaff => UserFactory::new()->tvpStaff()->createOne(),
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
