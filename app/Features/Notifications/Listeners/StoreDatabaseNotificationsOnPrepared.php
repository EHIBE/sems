<?php

declare(strict_types=1);

namespace App\Features\Notifications\Listeners;

use App\Features\Notifications\Actions\StoreDatabaseNotificationsAction;
use App\Features\Notifications\Events\NotificationPrepared;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;

final class StoreDatabaseNotificationsOnPrepared implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(private readonly StoreDatabaseNotificationsAction $store) {}

    public function handle(NotificationPrepared $event): void
    {
        $this->store->execute($event->plan, $this->attempts());
    }
}
