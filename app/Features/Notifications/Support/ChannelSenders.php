<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use Closure;

final class ChannelSenders
{
    /**
     * @var array<string, Closure(PlannedNotification, int): bool>
     */
    private array $senders = [];

    /**
     * @param  Closure(PlannedNotification, int): bool  $send  Returns true when the notice was delivered, false when the channel skipped it
     */
    public function register(NotificationChannel $channel, Closure $send): void
    {
        $this->senders[$channel->value] = $send;
    }

    public function send(NotificationChannel $channel, PlannedNotification $plan, int $attempt): bool
    {
        $sender = $this->senders[$channel->value] ?? null;

        return $sender === null ? false : $sender($plan, $attempt);
    }
}
