<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Features\Editions\Contracts\EditionCloseGuard;

final class FixedCloseGuard implements EditionCloseGuard
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(private readonly int $waiting) {}

    public function unpublishedResults(int $editionId): int
    {
        $this->asked[] = $editionId;

        return $this->waiting;
    }
}
