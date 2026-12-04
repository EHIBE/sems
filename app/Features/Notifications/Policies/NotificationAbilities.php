<?php

declare(strict_types=1);

namespace App\Features\Notifications\Policies;

final class NotificationAbilities
{
    public const string SUBSCRIBE_PUSH = 'notifications.push.subscribe';

    public const string UNSUBSCRIBE_PUSH = 'notifications.push.unsubscribe';
}
