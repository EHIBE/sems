<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class PublicRankingAccess
{
    public const string RELEASE_ABILITY = 'publicranking.release';

    public const string VIEW_RELEASE_STATUS_ABILITY = 'publicranking.view_release_status';

    public const string VIEW_UPCOMING_RELEASES_ABILITY = 'publicranking.view_upcoming_releases';

    public const string CURTAIN_ABILITY = 'publicranking.curtain';

    public const string REVEAL_ABILITY = 'publicranking.reveal';

    public const string MANAGE_SLIDES_ABILITY = 'publicranking.manage_slides';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canRelease(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }

    public function canViewReleaseStatus(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Publication);
    }

    public function canCurtain(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System || $actor->hasRole(Role::Organizer);
    }

    public function canReveal(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System || $actor->hasRole(Role::Organizer);
    }

    public function canViewUpcomingReleases(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer, Role::Publication);
    }

    public function canManageSlides(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer);
    }
}
