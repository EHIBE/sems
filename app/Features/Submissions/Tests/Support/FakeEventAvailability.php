<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Features\Events\Contracts\EventAvailability;

final class FakeEventAvailability implements EventAvailability
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(private readonly bool $accepts) {}

    public function acceptsResults(int $eventId): bool
    {
        $this->asked[] = $eventId;

        return $this->accepts;
    }
}
