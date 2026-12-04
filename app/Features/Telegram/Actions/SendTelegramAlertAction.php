<?php

declare(strict_types=1);

namespace App\Features\Telegram\Actions;

use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Support\DeliveryAttempt;
use App\Features\Submissions\Contracts\ResultSummaries;
use App\Features\Telegram\Support\ChatThrottle;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\TelegramClient;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class SendTelegramAlertAction
{
    public const string DISABLED_REASON = 'Telegram notifications are switched off.';

    public const string NOT_CONFIGURED_REASON = 'The Telegram bot token is not set.';

    public function __construct(
        private ChannelPolicy $policy,
        private SettingsReader $settings,
        private DeliveryAttempt $attempts,
        private TelegramClient $client,
        private MessageFormatter $formatter,
        private ChatThrottle $throttle,
        private ResultSummaries $summaries,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): void
    {
        $group = $plan->audience->group;
        $key = $group->isStaff() ? SettingKey::telegramChat($group->value) : null;
        $chatId = $key instanceof SettingKey ? $this->settings->string($key) : '';

        if ($chatId === '') {
            return;
        }

        $channel = NotificationChannel::Telegram;
        $targets = [new DeliveryTarget('telegram.'.$group->value, null)];
        $skipReason = $this->skipReason($plan);

        if ($skipReason !== null) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, $skipReason);

            return;
        }

        $result = $plan->message->type->isResult() && $plan->subjectId !== null ? $this->summaries->forVersion($plan->subjectId) : null;
        $this->throttle->holdSend((int) $chatId);
        $this->attempts->track($plan, $channel, $targets, $attempt, fn () => $this->client->send((int) $chatId, $this->formatter->alert($plan->message, $result)));
    }

    private function skipReason(PlannedNotification $plan): ?string
    {
        return match (true) {
            ! $this->policy->permits(NotificationChannel::Telegram, $plan->isRehearsal) => ChannelPolicy::REHEARSAL_REASON,
            ! $this->settings->boolean(SettingKey::FlagTelegramNotifications, $plan->message->editionId) => self::DISABLED_REASON,
            ! $this->client->isConfigured() => self::NOT_CONFIGURED_REASON,
            default => null,
        };
    }
}
