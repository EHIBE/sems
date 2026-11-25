<?php

declare(strict_types=1);

namespace App\Features\Telegram\Tests\Support;

use App\Features\Notifications\Tests\Support\FrozenClock;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

final class TelegramWorld
{
    public const string TOKEN = 'TEST-TOKEN';

    public const string SECRET = 'test-webhook-secret';

    public static function boot(string $now = '2026-12-14 08:05:00'): CarbonImmutable
    {
        $moment = CarbonImmutable::parse($now, 'UTC');

        app()->instance(Clock::class, new FrozenClock($moment));
        config([
            'services.telegram.token' => self::TOKEN,
            'services.telegram.username' => 'sems_test_bot',
            'services.telegram.webhook_secret' => self::SECRET,
        ]);
        Http::preventStrayRequests();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        return $moment;
    }
}
