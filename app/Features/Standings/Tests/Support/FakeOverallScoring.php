<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\DTOs\OverallScoringData;

final class FakeOverallScoring implements OverallScoring
{
    /**
     * @var array<int, OverallScoringData>
     */
    private array $scoring = [];

    public function set(int $editionId, OverallScoringData $scoring): void
    {
        $this->scoring[$editionId] = $scoring;
    }

    public function forEdition(int $editionId): OverallScoringData
    {
        return $this->scoring[$editionId] ?? OverallScoringData::accumulated();
    }
}
