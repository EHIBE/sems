<?php

declare(strict_types=1);

namespace App\Features\Reporting\Tests\Support;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;

final class Users
{
    public static function with(Role $role): Authenticatable&Actor
    {
        $factory = UserFactory::new();

        return match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };
    }

    public static function actor(Role $role): ActorData
    {
        return self::with($role)->toActorData();
    }

    public static function named(string $name): ActorData
    {
        return match ($name) {
            'system' => ActorData::system(),
            'judge' => new ActorData(ActorKind::Judge, 9, null, 'HYS-J03'),
            default => self::actor(Role::from($name)),
        };
    }
}
