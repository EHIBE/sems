<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Models\Event;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(10)]
final readonly class PurgeEventPointersAction implements RehearsalPurger
{
    public function execute(int $editionId): void
    {
        Event::withTrashed()
            ->where('edition_id', $editionId)
            ->update(['official_version_id' => null, 'locked_at' => null]);
    }
}
