<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\DeliberationData;

interface DeliberationQuery
{
    public function forEdition(int $editionId): DeliberationData;

    /**
     * @return list<AwardeeData> The active winners of open awards once the final deliberation is finalized, newest first, else none
     */
    public function finalizedAwardees(int $editionId): array;
}
