<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Models\Queries\NoEventResults;

it('is a result guard', function (): void {
    expect(new NoEventResults)->toBeInstanceOf(EventResultGuard::class);
});

it('reports no results for any event', function (int $eventId): void {
    expect(new NoEventResults()->hasResults($eventId))->toBeFalse();
})->with([
    'the first id' => 1,
    'an ordinary id' => 4242,
    'zero' => 0,
    'a negative id' => -7,
    'the largest id' => PHP_INT_MAX,
]);
