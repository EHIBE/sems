<?php

declare(strict_types=1);

namespace App\Features\Events\Tests\Support;

use App\Features\Events\Contracts\EventResultGuard;

final class RecordingEventResultGuard implements EventResultGuard
{
    /**
     * @var array<int, int>
     */
    public array $asked = [];

    public function hasResults(int $eventId): bool
    {
        $this->asked[] = $eventId;

        return false;
    }
}
