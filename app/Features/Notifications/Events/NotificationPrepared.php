<?php

declare(strict_types=1);

namespace App\Features\Notifications\Events;

use App\Features\Notifications\DTOs\PlannedNotification;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class NotificationPrepared implements ShouldDispatchAfterCommit
{
    public function __construct(public PlannedNotification $plan) {}
}
