<?php

declare(strict_types=1);

namespace App\Features\Health\Enums;

enum AlertKind: string
{
    case ReleaseLag = 'release_lag';
    case FailedJobs = 'failed_jobs';
    case SchedulerStale = 'scheduler_stale';
    case BackupLate = 'backup_late';
    case DiskSpaceLow = 'disk_space_low';
}
