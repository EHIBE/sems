<?php

declare(strict_types=1);

namespace App\Features\Health\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class HealthAccess
{
    public const string VIEW_ABILITY = 'health.view';

    public const string RETRY_JOB_ABILITY = 'health.retry_job';

    public const string TRIGGER_BACKUP_ABILITY = 'health.trigger_backup';

    public const string RUN_SCHEDULED_ABILITY = 'health.run_scheduled';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canView(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin);
    }

    public function canRetryJob(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin);
    }

    public function canTriggerBackup(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin);
    }

    public function canRunScheduled(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }
}
