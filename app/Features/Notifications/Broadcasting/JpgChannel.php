<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;

final readonly class JpgChannel
{
    public const string PATTERN = ChannelName::JPG_PATTERN;

    public function join(?object $user): bool
    {
        return $user instanceof Actor && $user->toActorData()->hasRole(Role::JpgAdmin);
    }
}
