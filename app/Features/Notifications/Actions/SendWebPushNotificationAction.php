<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\Contracts\WebPushGateway;
use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\DTOs\PushTarget;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Exceptions\DeliveryFailedException;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Support\DeliveryAttempt;
use App\Features\Notifications\Support\SummaryText;
use JsonException;

final readonly class SendWebPushNotificationAction
{
    public const string NOT_CONFIGURED_REASON = 'The web push keys are not set.';

    public const string NO_DEVICE_REASON = 'No recipient has allowed notifications on a device.';

    private const int BODY_LIMIT = 140;

    public function __construct(
        private ChannelPolicy $policy,
        private DeliveryAttempt $attempts,
        private WebPushGateway $gateway,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): bool
    {
        $userIds = $plan->audience->userIds;

        if ($userIds === []) {
            return false;
        }

        $channel = NotificationChannel::WebPush;

        if (! $this->policy->permits($channel, $plan->isRehearsal)) {
            return false;
        }

        $targets = array_map(static fn (int $userId): DeliveryTarget => new DeliveryTarget('user', $userId), $userIds);

        if (! $this->gateway->isConfigured()) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::NOT_CONFIGURED_REASON);

            return false;
        }

        $subscriptions = PushSubscription::query()->whereIn('user_id', $userIds)->orderBy('id')->get();

        if ($subscriptions->isEmpty()) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::NO_DEVICE_REASON);

            return false;
        }

        $payload = $this->payload($plan);
        $reachedIds = [];

        foreach ($subscriptions as $subscription) {
            $reachedIds[$subscription->user_id] = new DeliveryTarget('user', $subscription->user_id);
        }

        $reached = array_values($reachedIds);

        $this->attempts->track($plan, $channel, $reached, $attempt, function () use ($subscriptions, $payload): void {
            $delivered = false;
            $refused = false;

            foreach ($subscriptions as $subscription) {
                $report = $this->gateway->send(new PushTarget($subscription->endpoint, $subscription->p256dh, $subscription->auth), $payload);

                if ($report->expired) {
                    $subscription->delete();
                } elseif ($report->delivered) {
                    $delivered = true;
                } else {
                    $refused = true;
                }
            }

            if ($delivered) {
                return;
            }

            throw $refused ? DeliveryFailedException::webPushRefused() : DeliveryFailedException::webPushExpired();
        });

        return true;
    }

    private function payload(PlannedNotification $plan): string
    {
        $message = $plan->message;

        try {
            return json_encode([
                'title' => $message->type->label(),
                'body' => SummaryText::excerpt($message->summary, self::BODY_LIMIT),
                'url' => $message->url,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            return '{}';
        }
    }
}
