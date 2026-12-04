<?php

declare(strict_types=1);

namespace App\Features\Notifications\Providers;

use App\Features\Notifications\Actions\BroadcastRealtimeNotificationAction;
use App\Features\Notifications\Actions\PurgeNotificationLogAction;
use App\Features\Notifications\Actions\SendEmailNotificationAction;
use App\Features\Notifications\Actions\SendWebPushNotificationAction;
use App\Features\Notifications\Contracts\WebPushGateway;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Listeners\DeliverNotificationOnPrepared;
use App\Features\Notifications\Listeners\PrepareNotificationsOnDomainEvent;
use App\Features\Notifications\Listeners\StoreDatabaseNotificationsOnPrepared;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\Notifications\Policies\NotificationLogEntryPolicy;
use App\Features\Notifications\Policies\PushSubscriptionPolicy;
use App\Features\Notifications\Support\ChannelSenders;
use App\Features\Notifications\Support\MinishlinkWebPushGateway;
use App\Features\Notifications\Support\NotifiedEvents;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

final class NotificationsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([PurgeNotificationLogAction::class], RehearsalPurger::class);
        $this->app->bind(WebPushGateway::class, MinishlinkWebPushGateway::class);
        $this->app->singleton(ChannelSenders::class, static function (Container $container): ChannelSenders {
            $senders = new ChannelSenders;
            $senders->register(NotificationChannel::Reverb, static fn (PlannedNotification $plan, int $attempt): bool => $container->make(BroadcastRealtimeNotificationAction::class)->execute($plan, $attempt));
            $senders->register(NotificationChannel::Email, static fn (PlannedNotification $plan, int $attempt): bool => $container->make(SendEmailNotificationAction::class)->execute($plan, $attempt));
            $senders->register(NotificationChannel::WebPush, static fn (PlannedNotification $plan, int $attempt): bool => $container->make(SendWebPushNotificationAction::class)->execute($plan, $attempt));

            return $senders;
        });
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $gate->policy(NotificationLogEntry::class, NotificationLogEntryPolicy::class);
        $gate->policy(PushSubscription::class, PushSubscriptionPolicy::class);

        foreach (NotifiedEvents::classes() as $event) {
            $events->listen($event, PrepareNotificationsOnDomainEvent::class);
        }

        $events->listen(NotificationPrepared::class, StoreDatabaseNotificationsOnPrepared::class);
        $events->listen(NotificationPrepared::class, DeliverNotificationOnPrepared::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');
    }
}
