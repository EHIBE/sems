<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class PublicRankingAccess
{
    public const string RELEASE_ABILITY = 'publicranking.release';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canRelease(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }
}
