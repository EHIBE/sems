<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Shared\Support\Clock;
use App\Shared\Support\ScenarioClock;
use Closure;
use Illuminate\Contracts\Container\Container;

final readonly class DemoClockScope
{
    public function __construct(private Container $container) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function run(ScenarioClock $clock, Closure $callback): mixed
    {
        $previous = $this->container->make(Clock::class);
        $this->container->instance(Clock::class, $clock);

        try {
            return $callback();
        } finally {
            $this->container->instance(Clock::class, $previous);
        }
    }
}
