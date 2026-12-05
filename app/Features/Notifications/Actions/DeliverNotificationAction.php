<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\Actions\Engines\FallbackPlan;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Support\ChannelSenders;
use Throwable;

final readonly class DeliverNotificationAction
{
    public function __construct(
        private FallbackPlan $plan,
        private ChannelSenders $senders,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): void
    {
        $firstFailure = null;

        foreach ($this->plan->execute($plan->audience->group) as $step) {
            $delivered = false;

            foreach ($step as $channel) {
                try {
                    $delivered = $this->senders->send($channel, $plan, $attempt) || $delivered;
                } catch (Throwable $failure) {
                    $firstFailure ??= $failure;
                }
            }

            if ($delivered) {
                return;
            }
        }

        if ($firstFailure instanceof Throwable) {
            throw $firstFailure;
        }
    }
}
