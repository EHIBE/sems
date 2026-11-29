<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class AssignedSideData
{
    /**
     * @param  string  $label  The team code once the side is known, else its placeholder such as "Winner of Round 1"
     */
    public function __construct(
        public int $side,
        public ?int $eventEntryId,
        public ?string $teamCode,
        public string $label,
    ) {}
}
