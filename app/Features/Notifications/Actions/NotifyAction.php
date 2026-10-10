<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Support\NotificationComposer;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class NotifyAction
{
    public function __construct(
        private NotificationComposer $composer,
        private Dispatcher $events,
    ) {}

    public function execute(object $event): int
    {
        $plans = $this->composer->compose($event);

        foreach ($plans as $plan) {
            $this->events->dispatch(new NotificationPrepared($plan));
        }

        return count($plans);
    }
}
