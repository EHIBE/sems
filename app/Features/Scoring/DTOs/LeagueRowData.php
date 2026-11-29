<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class LeagueRowData
{
    public function __construct(
        public int $entryId,
        public int $rank,
        public int $played,
        public int $won,
        public int $drawn,
        public int $lost,
        public int $scoredThousandths,
        public int $concededThousandths,
        public int $points,
    ) {}

    public function differenceThousandths(): int
    {
        return $this->scoredThousandths - $this->concededThousandths;
    }
}
