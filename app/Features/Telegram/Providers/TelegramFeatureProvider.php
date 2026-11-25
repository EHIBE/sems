<?php

declare(strict_types=1);

namespace App\Features\Telegram\Providers;

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Telegram\Listeners\SendTelegramAlertOnPrepared;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

final class TelegramFeatureProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        $events->listen(NotificationPrepared::class, SendTelegramAlertOnPrepared::class);
    }
}
