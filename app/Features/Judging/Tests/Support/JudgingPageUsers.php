<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;

final class JudgingPageUsers
{
    public static function with(string $role): Authenticatable&Actor
    {
        $factory = UserFactory::new();

        return match (Role::from($role)) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };
    }
}
