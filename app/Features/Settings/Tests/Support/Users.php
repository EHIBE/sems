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
            Role::SuperAdmin => UserFactory::new()->superAdmin()->createOne(),
            Role::Admin => UserFactory::new()->admin()->createOne(),
            Role::Organizer => UserFactory::new()->organizer()->createOne(),
            Role::Tabulator => UserFactory::new()->tabulator()->createOne(),
            Role::Publication => UserFactory::new()->publication()->createOne(),
            Role::Volunteer => UserFactory::new()->volunteer()->createOne(),
        };
    }
}
