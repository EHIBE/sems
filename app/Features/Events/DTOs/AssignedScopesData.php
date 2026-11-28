<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class AssignedScopesData
{
    /**
     * @param  list<int>  $roundIds  The rounds of the event the volunteer covers
     */
    public function __construct(
        public bool $wholeEvent,
        public array $roundIds,
    ) {}

    public function covers(?int $roundId): bool
    {
        return $roundId === null ? $this->wholeEvent : in_array($roundId, $this->roundIds, true);
    }
}
