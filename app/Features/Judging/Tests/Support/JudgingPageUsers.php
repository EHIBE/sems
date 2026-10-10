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
            Role::JpgAdmin => $factory->jpgAdmin()->createOne(),
            Role::SsgOfficer => $factory->ssgOfficer()->createOne(),
            Role::CoaMember => $factory->coaMember()->createOne(),
            Role::TvpStaff => $factory->tvpStaff()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };
    }
}
