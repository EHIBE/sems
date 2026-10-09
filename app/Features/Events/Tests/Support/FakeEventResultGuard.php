<?php

declare(strict_types=1);

namespace App\Features\Events\Tests\Support;

use App\Features\Events\Contracts\EventResultGuard;

final readonly class FakeEventResultGuard implements EventResultGuard
{
    public function __construct(private bool $hasResults) {}

    public function hasResults(int $eventId): bool
    {
        return $this->hasResults;
    }
}
