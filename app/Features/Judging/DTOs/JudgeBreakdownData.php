<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Events\DTOs\EntryData;

final readonly class JudgeBreakdownData
{
    /**
     * @param  list<JudgeColumnData>  $judges  Ordered by handle
     * @param  list<EntryData>  $entries
     * @param  list<CriterionData>  $criteria
     * @param  array<int, array<int, array<int, int>>>  $scores  Thousandths keyed by assignment id, entry id and criterion id
     * @param  array<int, array<int, int|null>>  $totals  Hundredths out of 100 keyed by assignment id and entry id, null while a score is missing
     * @param  array<int, list<int>>  $dropped  The assignment ids whose total the trimmed mean drops, keyed by entry id
     */
    public function __construct(
        public array $judges,
        public array $entries,
        public array $criteria,
        public bool $hasScale,
        public array $scores,
        public array $totals,
        public array $dropped = [],
    ) {}

    public function isDropped(int $assignmentId, int $entryId): bool
    {
        return in_array($assignmentId, $this->dropped[$entryId] ?? [], true);
    }

    public function score(int $assignmentId, int $entryId, int $criterionId): ?int
    {
        return $this->scores[$assignmentId][$entryId][$criterionId] ?? null;
    }

    public function total(int $assignmentId, int $entryId): ?int
    {
        return $this->totals[$assignmentId][$entryId] ?? null;
    }

    /**
     * The place of the entry on the sheet of one judge, ties sharing the better place.
     */
    public function rank(int $assignmentId, int $entryId): ?int
    {
        $own = $this->total($assignmentId, $entryId);

        if ($own === null) {
            return null;
        }

        $better = array_filter($this->totals[$assignmentId] ?? [], static fn (?int $total): bool => $total !== null && $total > $own);

        return count($better) + 1;
    }
}
