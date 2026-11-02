<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

use App\Features\Editions\DTOs\OverallScoringData;

interface OverallScoring
{
    public function forEdition(int $editionId): OverallScoringData;
}
