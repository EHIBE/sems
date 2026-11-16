<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\AlertKind;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Health\Models\Queries\DiskFreeQuery;
use App\Features\Health\Models\Queries\FailedJobsQuery;
use App\Features\Health\Models\Queries\LastBackupQuery;
use App\Features\Health\Models\Queries\ReleaseLagQuery;
use App\Features\Health\Models\Queries\SchedulerHeartbeatQuery;
use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Support\HealthAuthorizer;
use App\Features\Health\Support\HealthCacheKeys;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

#[RequiresAbility(HealthAccess::RUN_SCHEDULED_ABILITY)]
final readonly class EvaluateHealthAlertsAction
{
    public const int REPEAT_SECONDS = 1800;

    public function __construct(
        private HealthAuthorizer $authorizer,
        private ReleaseLagQuery $releaseLag,
        private FailedJobsQuery $failedJobs,
        private SchedulerHeartbeatQuery $scheduler,
        private LastBackupQuery $lastBackup,
        private DiskFreeQuery $diskFree,
        private Repository $cache,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(ActorData $actor): int
    {
        $this->authorizer->authorize($actor, 'runScheduled', HealthAccess::RUN_SCHEDULED_ABILITY, 'run the health checks');

        $outcomes = [
            $this->raise(AlertKind::ReleaseLag, $this->releaseLag->card()),
            $this->raise(AlertKind::FailedJobs, $this->failedJobs->card()),
            $this->raise(AlertKind::SchedulerStale, $this->scheduler->card()),
            $this->raise(AlertKind::BackupLate, $this->lastBackup->card()),
            $this->raise(AlertKind::DiskSpaceLow, $this->diskFree->card()),
        ];

        return count(array_filter($outcomes));
    }

    private function raise(AlertKind $kind, HealthCardData $card): bool
    {
        if ($card->status !== HealthStatus::Critical) {
            return false;
        }

        if (! $this->cache->add(HealthCacheKeys::alert($kind), true, self::REPEAT_SECONDS)) {
            return false;
        }

        $this->dispatcher->dispatch(new AdminAlertRaised(
            kind: $kind->value,
            severity: $card->status->value,
            message: "{$card->name}: {$card->value}. {$card->detail}",
        ));

        return true;
    }
}
