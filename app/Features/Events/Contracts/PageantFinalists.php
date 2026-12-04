<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

interface PageantFinalists
{
    /**
     * @return list<int>|null The event entry ids of the segment that still compete after the cuts of the earlier segments. Null when no cut applies yet, so every entry competes
     */
    public function entryIdsOf(int $segmentId): ?array;
}
