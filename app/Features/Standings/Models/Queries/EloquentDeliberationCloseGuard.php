<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Deliberation;

final readonly class EloquentDeliberationCloseGuard implements DeliberationCloseGuard
{
    public function isDeliberating(int $editionId): bool
    {
        return Deliberation::query()
            ->where('edition_id', $editionId)
            ->where('status', DeliberationStatus::InDeliberation)
            ->exists();
    }
}
