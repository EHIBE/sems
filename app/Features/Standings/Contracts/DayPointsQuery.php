<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\DayPointsData;

interface DayPointsQuery
{
    /**
     * @param  string|null  $day  A Manila date, Y-m-d. Null or a day outside the edition picks today, else the latest past day
     */
    public function forEdition(int $editionId, ?string $day = null): DayPointsData;
}
