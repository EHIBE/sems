<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionRankingData
{
    /**
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     * @param  list<AdditionRankingRowData>  $rows  One row per ranked team
     */
    public function __construct(
        public int $editionId,
        public string $title,
        public string $awardedOn,
        public array $rows,
    ) {}
}
