<?php

declare(strict_types=1);

namespace App\Features\Notifications\Providers;

use App\Features\Notifications\Actions\PurgeNotificationLogAction;
use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Listeners\BroadcastRealtimeOnPrepared;
use App\Features\Notifications\Listeners\PrepareNotificationsOnDomainEvent;
use App\Features\Notifications\Listeners\StoreDatabaseNotificationsOnPrepared;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Policies\NotificationLogEntryPolicy;
use App\Features\Notifications\Support\NotifiedEvents;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

final class NotificationsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([PurgeNotificationLogAction::class], RehearsalPurger::class);
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $gate->policy(NotificationLogEntry::class, NotificationLogEntryPolicy::class);

        foreach (NotifiedEvents::classes() as $event) {
            $events->listen($event, PrepareNotificationsOnDomainEvent::class);
        }

        $events->listen(NotificationPrepared::class, StoreDatabaseNotificationsOnPrepared::class);
        $events->listen(NotificationPrepared::class, BroadcastRealtimeOnPrepared::class);
    }
}
