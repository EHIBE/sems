<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorKind;

final readonly class UserChannel
{
    public const string PATTERN = ChannelName::USER_PATTERN;

    public function join(?object $user, int|string $id): bool
    {
        $userId = ChannelName::id($id);

        if ($userId === null || ! $user instanceof Actor) {
            return false;
        }

        $actor = $user->toActorData();

        return $actor->kind === ActorKind::User && $actor->id === $userId;
    }
}
