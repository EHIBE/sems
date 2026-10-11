<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;

interface StandingsQuery
{
    public function latest(int $editionId, StandingView $view): ?StandingsData;
}
