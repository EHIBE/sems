<?php

declare(strict_types=1);

namespace App\Features\Notifications\Listeners;

use App\Features\Notifications\Actions\BroadcastRealtimeNotificationAction;
use App\Features\Notifications\Events\NotificationPrepared;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;

final class BroadcastRealtimeOnPrepared implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(private readonly BroadcastRealtimeNotificationAction $broadcast) {}

    public function handle(NotificationPrepared $event): void
    {
        $this->broadcast->execute($event->plan, $this->attempts());
    }
}
