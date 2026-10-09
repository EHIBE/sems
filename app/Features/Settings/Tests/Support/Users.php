<?php

declare(strict_types=1);

namespace App\Features\Settings\Tests\Support;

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
}
