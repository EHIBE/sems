<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\Models\NotificationLogEntry;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(40)]
final readonly class PurgeNotificationLogAction implements RehearsalPurger
{
    public function execute(int $editionId): void
    {
        NotificationLogEntry::query()->where('edition_id', $editionId)->delete();
    }
}
