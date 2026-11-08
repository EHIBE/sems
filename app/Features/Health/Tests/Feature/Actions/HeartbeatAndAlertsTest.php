<?php

declare(strict_types=1);

use App\Features\Health\Actions\EvaluateHealthAlertsAction;
use App\Features\Health\Actions\RecordHeartbeatAction;
use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\AlertKind;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Health\Exceptions\ForbiddenException;
use App\Features\Health\Models\Queries\DiskFreeQuery;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\FixedReleasableResults;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\Users;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Thrown;

use function Pest\Laravel\instance;

function healthBackupAndDisk(?int $backupAgeSeconds = 600, bool $diskIsFull = false): void
{
    Storage::fake('backups');

    if ($backupAgeSeconds !== null) {
        Storage::disk('backups')->put('sems/'.HealthWorld::ago($backupAgeSeconds)->format('Y-m-d-H-i-s').'.zip', 'zip');
    }

    $limit = $diskIsFull ? 0 : 101;

    instance(DiskFreeQuery::class, new DiskFreeQuery(['Storage' => sys_get_temp_dir()], $limit, $limit));
}

function healthAlertWorld(?int $releaseLagSeconds = null, ?int $tickAgoSeconds = 30, int $failedJobs = 0, ?int $backupAgeSeconds = 600, bool $diskIsFull = false): void
{
    Event::fake([AdminAlertRaised::class]);
    HealthWorld::freezeClock();
    EditionFactory::new()->real()->active()->createOne();
    instance(ReleasableResults::class, new FixedReleasableResults($releaseLagSeconds === null ? null : HealthWorld::ago($releaseLagSeconds)));
    healthBackupAndDisk($backupAgeSeconds, $diskIsFull);

    if ($tickAgoSeconds !== null) {
        Cache::forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago($tickAgoSeconds)->getTimestamp());
    }

    for ($number = 1; $number <= $failedJobs; $number++) {
        QueueRows::failed("uuid-{$number}");
    }
}

function healthRunAlerts(): int
{
    return resolve(EvaluateHealthAlertsAction::class)->execute(ActorData::system());
}

it('records the current time as the scheduler tick', function (): void {
    HealthWorld::freezeClock();

    resolve(RecordHeartbeatAction::class)->execute();

    expect(Cache::get(HealthCacheKeys::HEARTBEAT))->toBe(HealthWorld::now()->getTimestamp());
});

it('overwrites the previous tick', function (): void {
    $clock = HealthWorld::freezeClock();
    resolve(RecordHeartbeatAction::class)->execute();
    $clock->advance('+1 minute');

    resolve(RecordHeartbeatAction::class)->execute();

    expect(Cache::get(HealthCacheKeys::HEARTBEAT))->toBe(HealthWorld::now()->getTimestamp() + 60);
});

it('records the tick from the heartbeat command', function (): void {
    HealthWorld::freezeClock();

    $exitCode = Artisan::call('sems:health:heartbeat');

    expect($exitCode)->toBe(0)
        ->and(Cache::get(HealthCacheKeys::HEARTBEAT))->toBe(HealthWorld::now()->getTimestamp());
});

it('raises nothing while every measure is healthy', function (): void {
    healthAlertWorld();

    expect(healthRunAlerts())->toBe(0);

    Event::assertNotDispatched(AdminAlertRaised::class);
});

it('raises a release lag alert when the lag is over the threshold', function (): void {
    healthAlertWorld(releaseLagSeconds: 600);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 1);
    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'release_lag'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Release lag: 10 min late.'),
    );
});

it('raises a failed jobs alert when the failures reach the threshold', function (): void {
    healthAlertWorld(failedJobs: 1);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'failed_jobs'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Failed jobs: 1 failed.'),
    );
});

it('raises a scheduler alert when the last tick is older than the stale limit', function (): void {
    healthAlertWorld(tickAgoSeconds: 600);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'scheduler_stale'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Scheduler: 10 minutes ago.'),
    );
});

it('raises one alert per kind when all three measures are over their limits', function (): void {
    healthAlertWorld(releaseLagSeconds: 900, tickAgoSeconds: 900, failedJobs: 2);

    expect(healthRunAlerts())->toBe(3);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 3);
});

it('stays quiet for a warning that is below the alert limit', function (): void {
    healthAlertWorld(tickAgoSeconds: null, failedJobs: 1);
    instance(SettingsReader::class, FixedSettings::threshold(SettingKey::HealthFailedJobsThreshold, 3));

    expect(healthRunAlerts())->toBe(0);

    Event::assertNotDispatched(AdminAlertRaised::class);
});

it('stays quiet when no real edition is active', function (): void {
    Event::fake([AdminAlertRaised::class]);
    HealthWorld::freezeClock();
    instance(ReleasableResults::class, new FixedReleasableResults(HealthWorld::ago(7200)));
    Cache::forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(30)->getTimestamp());
    healthBackupAndDisk();

    expect(healthRunAlerts())->toBe(0);
});

it('raises a backup alert when the newest backup is older than three nightly rhythms', function (): void {
    healthAlertWorld(backupAgeSeconds: 259201);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 1);
    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'backup_late'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Last backup: 3 days ago.')
            && str_contains($alert->message, 'Expected every night.'),
    );
});

it('raises a backup alert when no backup exists at all', function (): void {
    healthAlertWorld(backupAgeSeconds: null);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'backup_late'
            && str_contains($alert->message, 'Last backup: No backup found.'),
    );
});

it('raises a backup alert when the backup disk cannot be reached', function (): void {
    healthAlertWorld();
    config(['backup.backup.destination.disks' => ['no-such-disk']]);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'backup_late'
            && str_contains($alert->message, 'Last backup: Disk unreachable.'),
    );
});

it('raises the backup alert when the archive would be written without a password in production', function (): void {
    healthAlertWorld();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: false));

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'backup_late'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Last backup: Not encrypted.')
            && str_contains($alert->message, 'SEMS_BACKUP_ARCHIVE_PASSWORD'),
    );
});

it('stays quiet for a backup that is late but not yet critical', function (int $ageSeconds): void {
    healthAlertWorld(backupAgeSeconds: $ageSeconds);

    expect(healthRunAlerts())->toBe(0);

    Event::assertNotDispatched(AdminAlertRaised::class);
})->with([
    'a fresh backup' => [600],
    'a day and a half' => [129600],
    'two days' => [172800],
    'exactly three days' => [259200],
]);

it('raises a disk alert when the fullest path reaches the critical limit', function (): void {
    healthAlertWorld(diskIsFull: true);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 1);
    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'disk_space_low'
            && $alert->severity === 'critical'
            && str_contains($alert->message, 'Disk free: ')
            && str_contains($alert->message, '% used)'),
    );
});

it('raises a disk alert when the disk space cannot be read', function (): void {
    healthAlertWorld();
    instance(DiskFreeQuery::class, new DiskFreeQuery(['Storage' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'no-such-folder-'.bin2hex(random_bytes(4))]));

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(
        AdminAlertRaised::class,
        static fn (AdminAlertRaised $alert): bool => $alert->kind === 'disk_space_low' && str_contains($alert->message, 'Disk free: Unreadable.'),
    );
});

it('stays quiet for a disk that is only at the warning limit', function (): void {
    healthAlertWorld();
    instance(DiskFreeQuery::class, new DiskFreeQuery(['Storage' => sys_get_temp_dir()], 0, 101));

    expect(healthRunAlerts())->toBe(0);

    Event::assertNotDispatched(AdminAlertRaised::class);
});

it('does not repeat a backup or disk alert inside the cooldown and repeats it once the cooldown has passed', function (): void {
    healthAlertWorld(backupAgeSeconds: 300000, diskIsFull: true);

    expect(healthRunAlerts())->toBe(2);
    expect(healthRunAlerts())->toBe(0);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 2);
    expect(Cache::has(HealthCacheKeys::alert(AlertKind::BackupLate)))->toBeTrue()
        ->and(Cache::has(HealthCacheKeys::alert(AlertKind::DiskSpaceLow)))->toBeTrue();

    Cache::forget(HealthCacheKeys::alert(AlertKind::BackupLate));
    Cache::forget(HealthCacheKeys::alert(AlertKind::DiskSpaceLow));

    expect(healthRunAlerts())->toBe(2);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 4);
});

it('stops alerting once the backup and the disk have recovered', function (): void {
    healthAlertWorld(backupAgeSeconds: 300000, diskIsFull: true);

    expect(healthRunAlerts())->toBe(2);

    healthBackupAndDisk();
    Cache::forget(HealthCacheKeys::alert(AlertKind::BackupLate));
    Cache::forget(HealthCacheKeys::alert(AlertKind::DiskSpaceLow));

    expect(healthRunAlerts())->toBe(0);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 2);
});

it('alerts for a late backup even while no real edition is active', function (): void {
    Event::fake([AdminAlertRaised::class]);
    HealthWorld::freezeClock();
    instance(ReleasableResults::class, new FixedReleasableResults(null));
    Cache::forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(30)->getTimestamp());
    healthBackupAndDisk(backupAgeSeconds: 300000);

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatched(AdminAlertRaised::class, static fn (AdminAlertRaised $alert): bool => $alert->kind === 'backup_late');
});

it('repeats the same alert at most once every thirty minutes', function (): void {
    healthAlertWorld(releaseLagSeconds: 600);

    expect(healthRunAlerts())->toBe(1);
    expect(healthRunAlerts())->toBe(0);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 1);

    Cache::forget(HealthCacheKeys::alert(AlertKind::ReleaseLag));

    expect(healthRunAlerts())->toBe(1);
    expect(EvaluateHealthAlertsAction::REPEAT_SECONDS)->toBe(1800);
});

it('throttles each kind on its own key', function (): void {
    healthAlertWorld(releaseLagSeconds: 600);

    expect(healthRunAlerts())->toBe(1);

    QueueRows::failed('uuid-1');

    expect(healthRunAlerts())->toBe(1);

    Event::assertDispatchedTimes(AdminAlertRaised::class, 2);
});

it('refuses everyone but the system to run the checks and audits the attempt', function (string $name): void {
    healthAlertWorld(releaseLagSeconds: 600);
    $actor = Users::named($name);

    Thrown::by(fn () => resolve(EvaluateHealthAlertsAction::class)->execute($actor), ForbiddenException::class);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['reason'])->toBe('health.run_scheduled')
        ->and(Cache::has(HealthCacheKeys::alert(AlertKind::ReleaseLag)))->toBeFalse();

    Event::assertNotDispatched(AdminAlertRaised::class);
})->with(['admin', 'organizer', 'tabulator', 'publication', 'volunteer', 'judge']);

it('raises the alerts from the console command', function (): void {
    healthAlertWorld(releaseLagSeconds: 600);

    $exitCode = Artisan::call('sems:health:check');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Raised 1 health alerts.');

    Event::assertDispatchedTimes(AdminAlertRaised::class, 1);
});
