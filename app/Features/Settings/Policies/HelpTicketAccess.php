<?php

declare(strict_types=1);

namespace App\Features\Settings\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class HelpTicketAccess
{
    public const string VIEW_ABILITY = 'helpdesk.view';

    public const string OPEN_ABILITY = 'helpdesk.open';

    public const string REPLY_ABILITY = 'helpdesk.reply';

    public const string CLOSE_ABILITY = 'helpdesk.close';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canViewAny(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canView(ActorData $actor, int $requesterId): bool
    {
        return $actor->hasRole(Role::Admin) || ($this->canViewAny($actor) && $actor->id === $requesterId);
    }

    public function canOpen(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canAnswer(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin);
    }
}
