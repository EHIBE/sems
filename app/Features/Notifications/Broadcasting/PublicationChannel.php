<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Shared\Authorization\Role;

final readonly class PublicationChannel extends EditionRoleChannel
{
    public const string PATTERN = ChannelName::TVP_PATTERN;

    protected function role(): Role
    {
        return Role::Publication;
    }
}
