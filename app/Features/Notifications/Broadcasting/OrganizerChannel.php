<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Shared\Authorization\Role;

final readonly class OrganizerChannel extends EditionRoleChannel
{
    public const string PATTERN = ChannelName::ORGANIZER_PATTERN;

    protected function role(): Role
    {
        return Role::Organizer;
    }
}
