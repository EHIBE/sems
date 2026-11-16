<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Models\Queries\EventLifecycle;
use App\Features\Verification\Tests\Support\QueryCounter;
use App\Features\Verification\Tests\Support\VerificationWorld;

function verificationLifecycleEvents(): void
{
    VerificationWorld::event();
    VerificationWorld::version(VerificationWorld::event());
    $official = VerificationWorld::event();
    VerificationWorld::point($official->eventId, VerificationWorld::version($official, VersionState::Approved));
}

it('reads a page of the event lifecycle with a fixed number of queries however many events it shows', function (): void {
    VerificationWorld::freezeClock();
    verificationLifecycleEvents();
    resolve(EventLifecycle::class)->page(null, null, 1, 25);
    $three = QueryCounter::during(static fn () => resolve(EventLifecycle::class)->page(null, null, 1, 25));

    foreach (range(1, 7) as $ignored) {
        verificationLifecycleEvents();
    }

    $page = resolve(EventLifecycle::class)->page(null, null, 1, 25);
    $twentyFour = QueryCounter::during(static fn () => resolve(EventLifecycle::class)->page(null, null, 1, 25));

    expect($page->items())->toHaveCount(24);
    expect($twentyFour)->toBe($three);
    expect($twentyFour)->toBeLessThanOrEqual(9);
});
