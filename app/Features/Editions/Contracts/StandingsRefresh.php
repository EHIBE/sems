<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

interface StandingsRefresh
{
    public function afterScoringChange(int $editionId): void;
}
