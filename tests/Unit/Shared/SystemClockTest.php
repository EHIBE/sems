<?php

declare(strict_types=1);

use App\Shared\Support\SystemClock;
use Carbon\CarbonImmutable;

it('returns an immutable instant that follows the test clock', function (): void {
    CarbonImmutable::setTestNow('2026-12-14 14:02:11');

    $now = (new SystemClock)->now();

    expect($now)->toBeInstanceOf(CarbonImmutable::class)
        ->and($now->toDateTimeString())->toBe('2026-12-14 14:02:11');

    CarbonImmutable::setTestNow();
});
