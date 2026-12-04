<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions\Engines;

use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\RecipientGroup;

final readonly class FallbackPlan
{
    /**
     * @return list<list<NotificationChannel>> Steps in order. Channels of one step go out together, the next step runs only when none of them delivered
     */
    public function execute(RecipientGroup $group): array
    {
        if ($group->isStaff()) {
            return [[NotificationChannel::Reverb], [NotificationChannel::Email]];
        }

        if ($group->isJudge()) {
            return [[NotificationChannel::Reverb]];
        }

        return [[NotificationChannel::Reverb, NotificationChannel::WebPush]];
    }
}
