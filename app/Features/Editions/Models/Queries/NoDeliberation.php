<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Queries;

use App\Features\Editions\Contracts\DeliberationCloseGuard;

final readonly class NoDeliberation implements DeliberationCloseGuard
{
    public function isDeliberating(int $editionId): bool
    {
        return false;
    }
}
