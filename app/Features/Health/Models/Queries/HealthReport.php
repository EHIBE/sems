<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;

final readonly class HealthReport
{
    public function __construct(
        private QueueDepthQuery $queueDepth,
        private FailedJobsQuery $failedJobs,
        private SchedulerHeartbeatQuery $scheduler,
        private ReleaseLagQuery $releaseLag,
        private LastReleaseRunQuery $lastReleaseRun,
        private ReverbConnectionQuery $reverb,
        private LastBackupQuery $lastBackup,
        private DiskFreeQuery $diskFree,
        private VersionsQuery $versions,
    ) {}

    /**
     * @return array<int, HealthCardData>
     */
    public function cards(): array
    {
        return [
            $this->queueDepth->card(),
            $this->failedJobs->card(),
            $this->scheduler->card(),
            $this->releaseLag->card(),
            $this->lastReleaseRun->card(),
            $this->reverb->card(),
            $this->lastBackup->card(),
            $this->diskFree->card(),
            $this->versions->card(),
        ];
    }
}
