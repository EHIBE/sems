<?php

declare(strict_types=1);

namespace App\Features\Notifications\Listeners;

use App\Features\Notifications\Actions\NotifyAction;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;

final class PrepareNotificationsOnDomainEvent implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(private readonly NotifyAction $notify) {}

    public function handle(object $event): void
    {
        $this->notify->execute($event);
    }
}
