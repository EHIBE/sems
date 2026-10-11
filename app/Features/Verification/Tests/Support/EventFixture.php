<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

final readonly class EventFixture
{
    /**
     * @param  list<int>  $entryIds
     * @param  array<int, string>  $codes  Department code of each entry, keyed by entry id
     */
    public function __construct(
        public int $eventId,
        public int $editionId,
        public array $entryIds,
        public array $codes,
    ) {}
}
