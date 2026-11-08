<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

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

    public static function tabulator(): ActorData
    {
        return self::actor(Role::Tabulator);
    }

    public static function named(string $name): ActorData
    {
        return match ($name) {
            'system' => ActorData::system(),
            'judge' => self::judge(),
            default => self::actor(Role::from($name)),
        };
    }

    public static function judge(int $id = 9): ActorData
    {
        return new ActorData(ActorKind::Judge, $id, null, 'HYS-J03');
    }
}
