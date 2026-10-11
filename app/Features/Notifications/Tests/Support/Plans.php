<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Support\NotificationComposer;
use RuntimeException;

final class Plans
{
    /**
     * @return list<PlannedNotification>
     */
    public static function compose(object $event): array
    {
        return resolve(NotificationComposer::class)->compose($event);
    }

    /**
     * @param  list<PlannedNotification>  $plans
     */
    public static function plan(array $plans, string $group): PlannedNotification
    {
        foreach ($plans as $plan) {
            if ($plan->audience->group->value === $group) {
                return $plan;
            }
        }

        throw new RuntimeException('No notification for the group '.$group);
    }

    /**
     * @param  list<PlannedNotification>  $plans
     */
    public static function message(array $plans, string $group): NotificationMessage
    {
        return self::plan($plans, $group)->message;
    }
}
