<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Events\DatabaseNotificationsStored;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Support\DatabaseInbox;
use App\Features\Notifications\Support\DeliveryAttempt;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class StoreDatabaseNotificationsAction
{
    public const string DISABLED_REASON = 'Database notifications are switched off.';

    private const int MAX_CHANNELS_PER_CALL = 100;

    public function __construct(
        private ChannelPolicy $policy,
        private SettingsReader $settings,
        private DeliveryAttempt $attempts,
        private DatabaseInbox $inbox,
        private Dispatcher $events,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): void
    {
        $userIds = $plan->audience->userIds;

        if ($userIds === []) {
            return;
        }

        $channel = NotificationChannel::Database;
        $targets = array_map(
            static fn (int $userId): DeliveryTarget => new DeliveryTarget('user', $userId),
            $userIds,
        );

        if (! $this->policy->permits($channel, $plan->isRehearsal)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, ChannelPolicy::REHEARSAL_REASON);

            return;
        }

        if (! $this->settings->boolean(SettingKey::FlagDatabaseNotifications, $plan->message->editionId)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::DISABLED_REASON);

            return;
        }

        $this->attempts->track($plan, $channel, $targets, $attempt, function () use ($plan, $userIds): void {
            $this->inbox->store($plan, $userIds);
        });

        $this->refreshBells($plan, $userIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    private function refreshBells(PlannedNotification $plan, array $userIds): void
    {
        if (! $this->policy->permits(NotificationChannel::Reverb, $plan->isRehearsal)) {
            return;
        }

        if (! $this->settings->boolean(SettingKey::FlagReverbNotifications, $plan->message->editionId)) {
            return;
        }

        foreach (array_chunk($userIds, self::MAX_CHANNELS_PER_CALL) as $chunk) {
            $this->events->dispatch(new DatabaseNotificationsStored($chunk));
        }
    }
}
