<?php

declare(strict_types=1);

namespace App\Features\Health\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class HealthPolicy
{
    public function __construct(private HealthAccess $access) {}

    public function view(Actor|ActorData $actor): bool
    {
        return $this->access->canView($this->access->data($actor));
    }

    public function retryJob(Actor|ActorData $actor): bool
    {
        return $this->access->canRetryJob($this->access->data($actor));
    }

    public function triggerBackup(Actor|ActorData $actor): bool
    {
        return $this->access->canTriggerBackup($this->access->data($actor));
    }

    public function runScheduled(Actor|ActorData $actor): bool
    {
        return $this->access->canRunScheduled($this->access->data($actor));
    }
}
