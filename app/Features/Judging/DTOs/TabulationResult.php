<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationResult
{
    /**
     * @param  list<TabulatedEntry>  $entries  Best rank first, entry id as the last resort for the listing order only
     * @param  int  $denominator  Every numerator divides by this number: judges x scale maximum (thousandths) x 100
     */
    public function __construct(
        public array $entries,
        public int $judgeCount,
        public int $denominator,
    ) {}

    /**
     * @return array{judge_count: int, denominator: int, entries: list<array{entry_id: int, numerator: int, total_thousandths: int, rank: int, tied: bool}>}
     */
    public function toArray(): array
    {
        return [
            'judge_count' => $this->judgeCount,
            'denominator' => $this->denominator,
            'entries' => array_map(
                static fn (TabulatedEntry $entry): array => [
                    'entry_id' => $entry->entryId,
                    'numerator' => $entry->numerator,
                    'total_thousandths' => $entry->totalThousandths,
                    'rank' => $entry->rank,
                    'tied' => $entry->isTied,
                ],
                $this->entries,
            ),
        ];
    }
}
