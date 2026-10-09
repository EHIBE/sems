<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class TiedGroupData
{
    /**
     * @param  list<int>  $departmentIds  Sorted by id
     * @param  array<int, string>  $codesById  Department code keyed by department id
     */
    public function __construct(
        public int $rank,
        public array $departmentIds,
        public array $codesById,
    ) {}

    public function key(): string
    {
        return implode(',', $this->departmentIds);
    }

    public function label(): string
    {
        return 'Rank '.$this->rank.': '.implode(', ', $this->codesById);
    }
}
