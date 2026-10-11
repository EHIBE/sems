<?php

declare(strict_types=1);

namespace App\Features\Standings\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class StandingsAccess
{
    public const string RECOMPUTE_ABILITY = 'standings.recompute';

    public const string DECIDE_TIE_ABILITY = 'standings.decide_tie';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canView(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff);
    }

    public function canRecompute(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System || $actor->hasRole(Role::CoaMember);
    }

    public function canDecideTie(ActorData $actor): bool
    {
        return $actor->hasRole(Role::CoaMember);
    }
}
