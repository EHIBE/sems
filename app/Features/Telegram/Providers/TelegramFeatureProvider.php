<?php

declare(strict_types=1);

namespace App\Features\Telegram\Providers;

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Telegram\Console\PollTelegramUpdatesCommand;
use App\Features\Telegram\Console\RegisterTelegramCommandsCommand;
use App\Features\Telegram\Console\SetTelegramWebhookCommand;
use App\Features\Telegram\Listeners\SendTelegramAlertOnPrepared;
use App\Features\Telegram\Support\CommandRegistry;
use App\Features\Telegram\Support\Commands\DepartmentCommand;
use App\Features\Telegram\Support\Commands\HelpCommand;
use App\Features\Telegram\Support\Commands\LinkCommand;
use App\Features\Telegram\Support\Commands\LiveCommand;
use App\Features\Telegram\Support\Commands\MedalsCommand;
use App\Features\Telegram\Support\Commands\PendingCommand;
use App\Features\Telegram\Support\Commands\ResultsCommand;
use App\Features\Telegram\Support\Commands\ScheduleCommand;
use App\Features\Telegram\Support\Commands\StandingsCommand;
use App\Features\Telegram\Support\Commands\StartCommand;
use App\Features\Telegram\Support\Commands\UpcomingCommand;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\RateLimiters;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

final class TelegramFeatureProvider extends ServiceProvider
{
    public const array COMMANDS = [
        StartCommand::class,
        HelpCommand::class,
        StandingsCommand::class,
        MedalsCommand::class,
        ResultsCommand::class,
        DepartmentCommand::class,
        ScheduleCommand::class,
        LiveCommand::class,
        UpcomingCommand::class,
        PendingCommand::class,
        LinkCommand::class,
    ];

    public function register(): void
    {
        $this->app->singleton(CommandRegistry::class, static fn (Container $container): CommandRegistry => new CommandRegistry($container, self::COMMANDS));
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(NotificationPrepared::class, SendTelegramAlertOnPrepared::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php', ['throttle:'.RateLimiters::TELEGRAM_WEBHOOK]);

        if ($this->app->runningInConsole()) {
            $this->commands([SetTelegramWebhookCommand::class, RegisterTelegramCommandsCommand::class, PollTelegramUpdatesCommand::class]);
        }
    }
}
