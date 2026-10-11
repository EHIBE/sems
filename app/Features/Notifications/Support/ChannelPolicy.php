<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\Enums\NotificationChannel;

final readonly class ChannelPolicy
{
    public const string REHEARSAL_REASON = 'Rehearsal editions never use external channels.';

    public function permits(NotificationChannel $channel, bool $isRehearsal): bool
    {
        if (! $isRehearsal) {
            return true;
        }

        return ! $channel->isExternal();
    }
}
