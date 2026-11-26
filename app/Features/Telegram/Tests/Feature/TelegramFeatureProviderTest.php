<?php

declare(strict_types=1);

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\Listeners\SendTelegramAlertOnPrepared;
use App\Features\Telegram\Providers\TelegramFeatureProvider;
use App\Features\Telegram\Support\CommandRegistry;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

it('is listed in the bootstrap providers', function (): void {
    $registered = require base_path('bootstrap/providers.php');

    expect($registered)->toContain(TelegramFeatureProvider::class);
});

it('listens to prepared notifications', function (): void {
    Event::fake();

    Event::assertListening(NotificationPrepared::class, SendTelegramAlertOnPrepared::class);
});

it('serves the webhook as a throttled stateless api route', function (): void {
    $route = Route::getRoutes()->getByName('api.telegram.webhook');

    expect($route?->uri())->toBe('api/v1/telegram/webhook')
        ->and($route?->methods())->toBe(['POST'])
        ->and($route?->gatherMiddleware())->toContain('api', 'throttle:'.RateLimiters::TELEGRAM_WEBHOOK);
});

it('registers every bot command once and the three console commands', function (): void {
    $names = array_map(static fn (BotCommand $command): string => $command->name(), resolve(CommandRegistry::class)->all());

    expect($names)->toBe(['start', 'help', 'standings', 'medals', 'results', 'department', 'schedule', 'live', 'upcoming', 'pending', 'link'])
        ->and(array_keys(Artisan::all()))->toContain('sems:telegram:webhook', 'sems:telegram:commands', 'sems:telegram:poll');
});
