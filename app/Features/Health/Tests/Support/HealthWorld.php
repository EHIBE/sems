<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use App\Features\Health\Support\DisplayTime;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as ConfigRepository;

final class HealthWorld
{
    public const string NOW = '2026-12-14 06:00:00';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::NOW, 'UTC');
    }

    public static function ago(int $seconds): CarbonImmutable
    {
        return self::now()->subSeconds($seconds);
    }

    public static function clock(): FrozenClock
    {
        return new FrozenClock(self::now());
    }

    public static function freezeClock(): FrozenClock
    {
        $clock = self::clock();

        app()->instance(Clock::class, $clock);

        return $clock;
    }

    public static function cache(): Repository
    {
        return new Repository(new ArrayStore);
    }

    public static function display(string $timezone = 'Asia/Manila'): DisplayTime
    {
        return new DisplayTime(new ConfigRepository(['sems' => ['display_timezone' => $timezone]]));
    }
}
