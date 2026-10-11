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
            Role::JpgAdmin => $factory->jpgAdmin()->createOne(),
            Role::SsgOfficer => $factory->ssgOfficer()->createOne(),
            Role::CoaMember => $factory->coaMember()->createOne(),
            Role::TvpStaff => $factory->tvpStaff()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };
    }

    public static function actor(Role $role): ActorData
    {
        return self::with($role)->toActorData();
    }

    public static function coa(): ActorData
    {
        return self::actor(Role::CoaMember);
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
