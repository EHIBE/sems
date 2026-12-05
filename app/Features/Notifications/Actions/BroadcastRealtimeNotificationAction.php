<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\Broadcasting\ChannelName;
use App\Features\Notifications\DTOs\Audience;
use App\Features\Notifications\DTOs\BroadcastRoute;
use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Events\BroadcastNotification;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Support\DeliveryAttempt;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class BroadcastRealtimeNotificationAction
{
    public const string DISABLED_REASON = 'Realtime notifications are switched off.';

    private const int MAX_CHANNELS_PER_CALL = 100;

    public function __construct(
        private ChannelPolicy $policy,
        private SettingsReader $settings,
        private DeliveryAttempt $attempts,
        private Dispatcher $events,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): bool
    {
        $routes = $this->routes($plan->audience, $plan->message->editionId);

        if ($routes === []) {
            return false;
        }

        $channel = NotificationChannel::Reverb;
        $targets = array_map(static fn (BroadcastRoute $route): DeliveryTarget => $route->target, $routes);

        if (! $this->policy->permits($channel, $plan->isRehearsal)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, ChannelPolicy::REHEARSAL_REASON);

            return false;
        }

        if (! $this->settings->boolean(SettingKey::FlagReverbNotifications, $plan->message->editionId)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::DISABLED_REASON);

            return false;
        }

        $names = array_map(static fn (BroadcastRoute $route): string => $route->channel, $routes);

        $this->attempts->track($plan, $channel, $targets, $attempt, function () use ($names, $plan): void {
            foreach (array_chunk($names, self::MAX_CHANNELS_PER_CALL) as $chunk) {
                $this->events->dispatch(new BroadcastNotification($chunk, $plan->message));
            }
        });

        return true;
    }

    /**
     * @return list<BroadcastRoute>
     */
    private function routes(Audience $audience, ?int $editionId): array
    {
        if ($audience->group->isStaff()) {
            return $this->roleRoutes($audience->group, $editionId);
        }

        if ($audience->group->isJudge()) {
            return array_map(
                static fn (int $assignmentId): BroadcastRoute => new BroadcastRoute(ChannelName::judge($assignmentId), new DeliveryTarget('judge', $assignmentId)),
                $audience->judgeAssignmentIds,
            );
        }

        return array_map(
            static fn (int $userId): BroadcastRoute => new BroadcastRoute(ChannelName::user($userId), new DeliveryTarget('user', $userId)),
            $audience->userIds,
        );
    }

    /**
     * @return list<BroadcastRoute>
     */
    private function roleRoutes(RecipientGroup $group, ?int $editionId): array
    {
        $name = ChannelName::role($group, $editionId);

        if ($name === null) {
            return [];
        }

        $scopeId = $group === RecipientGroup::Admin ? null : $editionId;

        return [new BroadcastRoute($name, new DeliveryTarget('role.'.$group->value, $scopeId))];
    }
}
