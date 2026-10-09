<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use Carbon\CarbonImmutable;

interface ReleasableResults
{
    /**
     * Ids of official final-ranking versions of the edition whose release time has passed and that are not yet published.
     *
     * @return array<int, int>
     */
    public function dueVersionIds(int $editionId, CarbonImmutable $now): array;

    /**
     * The release time of the earliest official final-ranking version of the edition that is due and not yet published, or null.
     */
    public function oldestDueSince(int $editionId, CarbonImmutable $now): ?CarbonImmutable;
}
