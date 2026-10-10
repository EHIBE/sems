<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use App\Features\Submissions\Contracts\ReleasableResults;
use Carbon\CarbonImmutable;

final class FixedReleasableResults implements ReleasableResults
{
    /**
     * @var array<int, array{int, CarbonImmutable}>
     */
    public array $asked = [];

    public function __construct(private readonly ?CarbonImmutable $dueSince) {}

    public function dueVersionIds(int $editionId, CarbonImmutable $now): array
    {
        return [];
    }

    public function oldestDueSince(int $editionId, CarbonImmutable $now): ?CarbonImmutable
    {
        $this->asked[] = [$editionId, $now];

        return $this->dueSince;
    }
}
