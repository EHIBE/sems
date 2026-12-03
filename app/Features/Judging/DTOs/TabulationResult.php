<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationResult
{
    /**
     * @param  list<TabulatedEntry>  $entries  Best rank first, entry id as the last resort for the listing order only
     * @param  int  $denominator  Every numerator divides by this number: judges x common maximum (thousandths) x 100, where the common maximum is the scale maximum when every criterion shares it
     */
    public function __construct(
        public array $entries,
        public int $judgeCount,
        public int $denominator,
    ) {}

    /**
     * @return array{judge_count: int, denominator: int, entries: list<array{entry_id: int, numerator: int, total_thousandths: int, rank: int, tied: bool, rank_sum?: int}>}
     */
    public function toArray(): array
    {
        return [
            'judge_count' => $this->judgeCount,
            'denominator' => $this->denominator,
            'entries' => array_map($this->entryArray(...), $this->entries),
        ];
    }

    /**
     * @return array{entry_id: int, numerator: int, total_thousandths: int, rank: int, tied: bool, rank_sum?: int}
     */
    private function entryArray(TabulatedEntry $entry): array
    {
        $row = [
            'entry_id' => $entry->entryId,
            'numerator' => $entry->numerator,
            'total_thousandths' => $entry->totalThousandths,
            'rank' => $entry->rank,
            'tied' => $entry->isTied,
        ];

        if ($entry->rankSum !== null) {
            $row['rank_sum'] = $entry->rankSum;
        }

        return $row;
    }
}
