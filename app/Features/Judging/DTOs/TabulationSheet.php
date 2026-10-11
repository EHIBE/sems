<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationSheet
{
    /**
     * @param  array<int, array<int, int>>  $values  Thousandths keyed by entry id, then by criterion id
     */
    public function __construct(
        public int $judgeAssignmentId,
        public array $values,
    ) {}
}
