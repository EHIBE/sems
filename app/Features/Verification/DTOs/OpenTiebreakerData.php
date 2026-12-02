<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class OpenTiebreakerData
{
    /**
     * @param  list<int>  $entryIds  The pageant entries that share a place in the crown
     */
    public function __construct(
        public int $pageantId,
        public int $segmentId,
        public array $entryIds,
    ) {}
}
