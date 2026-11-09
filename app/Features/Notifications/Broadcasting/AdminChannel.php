<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;

final readonly class AdminChannel
{
    public const string PATTERN = ChannelName::ADMIN_PATTERN;

    public function join(?object $user): bool
    {
        return $user instanceof Actor && $user->toActorData()->hasRole(Role::Admin);
    }
}
