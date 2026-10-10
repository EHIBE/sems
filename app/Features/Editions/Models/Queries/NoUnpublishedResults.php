<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Queries;

use App\Features\Editions\Contracts\EditionCloseGuard;

final readonly class NoUnpublishedResults implements EditionCloseGuard
{
    public function unpublishedResults(int $editionId): int
    {
        return 0;
    }
}
