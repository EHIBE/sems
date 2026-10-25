<?php

declare(strict_types=1);

use App\Features\Health\Actions\RunFrequentBackupAction;
use App\Features\Health\Actions\TriggerBackupAction;
use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Exceptions\BackupFailedException;
use App\Features\Health\Exceptions\ForbiddenException;
use App\Features\Health\Exceptions\InvalidHealthActionException;
use App\Features\Health\Jobs\RunBackupJob;
use App\Features\Health\Support\BackupQueueMarker;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\Attempt;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\FailingAuditRecorder;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\RecordingKernel;
use App\Features\Health\Tests\Support\RecordingLogger;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Settings\SettingsReader;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Psr\Log\LoggerInterface;

use function Pest\Laravel\instance;

function healthTriggerBackup(ActorData $actor, BackupScope $scope = BackupScope::Full): void
{
    resolve(TriggerBackupAction::class)->execute($actor, $scope);
}

it('queues a full backup, audits it and marks it pending', function (): void {
    Bus::fake();
    HealthWorld::freezeClock();
    $admin = Users::with(Role::JpgAdmin);

    healthTriggerBackup($admin->toActorData());

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
    Bus::assertDispatched(RunBackupJob::class, static fn (RunBackupJob $job): bool => $job->scope === BackupScope::Full);

    $rows = AuditRows::all('backup.triggered');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_type'])->toBe('user')
        ->and($rows[0]['actor_id'])->toBe($admin->toActorData()->id)
        ->and($rows[0]['subject_type'])->toBe('backup')
        ->and($rows[0]['after'])->toBe(['scope' => 'full'])
        ->and(resolve(BackupQueueMarker::class)->requestedAt()?->equalTo(HealthWorld::now()))->toBeTrue();
});

it('queues a database only backup when asked', function (): void {
    Bus::fake();

    healthTriggerBackup(Users::actor(Role::JpgAdmin), BackupScope::Database);

    Bus::assertDispatched(RunBackupJob::class, static fn (RunBackupJob $job): bool => $job->scope === BackupScope::Database);

    $rows = AuditRows::all('backup.triggered');

    expect($rows[0]['after'])->toBe(['scope' => 'database']);
});

it('refuses a second backup while one is queued and keeps only the first audit row', function (): void {
    Bus::fake();
    $admin = Users::actor(Role::JpgAdmin);
    healthTriggerBackup($admin);

    $exception = Attempt::failing(function () use ($admin): void {
        healthTriggerBackup($admin, BackupScope::Database);
    }, InvalidHealthActionException::class);

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toHaveKey('errors.backup')
        ->and(AuditRows::count('backup.triggered'))->toBe(1);
});

it('refuses everyone but the jpg administrator and audits the attempt', function (string $name): void {
    Bus::fake();
    $actor = Users::named($name);

    Attempt::failing(function () use ($actor): void {
        healthTriggerBackup($actor);
    }, ForbiddenException::class);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['reason'])->toBe('health.trigger_backup')
        ->and($rows[0]['subject_type'])->toBe('backup')
        ->and(AuditRows::count('backup.triggered'))->toBe(0)
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();

    Bus::assertNotDispatched(RunBackupJob::class);
})->with(['ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge', 'system']);

it('queues nothing and claims nothing when the audit row cannot be written', function (): void {
    Bus::fake();
    instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::BackupTriggered));
    $admin = Users::actor(Role::JpgAdmin);

    $exception = Attempt::failing(function () use ($admin): void {
        healthTriggerBackup($admin);
    }, RuntimeException::class);

    expect($exception->getMessage())->toBe('The audit log is unavailable.')
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();

    Bus::assertNotDispatched(RunBackupJob::class);
});

function healthHandleBackupJob(
    BackupScope $scope,
    Kernel $kernel,
    ?BackupArchiveData $archive = null,
    ?LoggerInterface $logger = null,
): void {
    new RunBackupJob($scope)->handle(
        $kernel,
        resolve(BackupQueueMarker::class),
        $archive ?? new BackupArchiveData(isProduction: false, hasPassword: false),
        $logger ?? new RecordingLogger,
    );
}

it('runs the backup command for the queued scope, isolated, and frees the marker', function (BackupScope $scope, bool $onlyDatabase): void {
    $kernel = new RecordingKernel;
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    healthHandleBackupJob($scope, $kernel);

    $isolated = ['--isolated' => RunBackupJob::ALREADY_RUNNING_EXIT_CODE];

    expect($kernel->calls)->toBe([['backup:run', $onlyDatabase ? ['--only-db' => true, ...$isolated] : $isolated]])
        ->and($marker->requestedAt())->toBeNull();
})->with([
    'full' => [BackupScope::Full, false],
    'database only' => [BackupScope::Database, true],
]);

it('asks for the isolation lock with an exit code that the backup command never returns itself', function (): void {
    expect(RunBackupJob::ALREADY_RUNNING_EXIT_CODE)->toBe(75)
        ->and(RunBackupJob::ALREADY_RUNNING_EXIT_CODE)->not->toBe(Command::SUCCESS)
        ->and(RunBackupJob::ALREADY_RUNNING_EXIT_CODE)->not->toBe(Command::FAILURE);
});

it('skips the run without failing when another backup holds the isolation lock and records the skip', function (): void {
    $kernel = new RecordingKernel(exitCode: RunBackupJob::ALREADY_RUNNING_EXIT_CODE);
    $logger = new RecordingLogger;
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    healthHandleBackupJob(BackupScope::Database, $kernel, logger: $logger);

    expect($logger->records)->toBe([['warning', 'Backup skipped: another backup is already running.', ['scope' => 'database']]])
        ->and($marker->requestedAt())->toBeNull();
});

it('skips the run against the real backup command while another run holds its lock', function (): void {
    Storage::fake('backups');
    $lockName = 'framework'.DIRECTORY_SEPARATOR.'command-backup:run';
    $running = Cache::lock($lockName, 60);
    $logger = new RecordingLogger;
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    expect($running->get())->toBeTrue();

    healthHandleBackupJob(BackupScope::Full, resolve(Kernel::class), logger: $logger);

    expect($logger->records)->toHaveCount(1)
        ->and($logger->records[0][1])->toBe('Backup skipped: another backup is already running.')
        ->and($marker->requestedAt())->toBeNull()
        ->and(Cache::lock($lockName, 60)->get())->toBeFalse();

    $running->release();
});

it('fails the job and frees the marker when the backup command reports an error', function (): void {
    $kernel = new RecordingKernel(exitCode: 1);
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    $exception = Attempt::failing(function () use ($kernel): void {
        healthHandleBackupJob(BackupScope::Full, $kernel);
    }, BackupFailedException::class);

    expect($exception->getMessage())->toContain('exit code 1')
        ->and($marker->requestedAt())->toBeNull();
});

it('frees the marker when the backup command crashes', function (): void {
    $kernel = new RecordingKernel(fails: true);
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    $exception = Attempt::failing(function () use ($kernel): void {
        healthHandleBackupJob(BackupScope::Full, $kernel);
    }, RuntimeException::class);

    expect($exception->getMessage())->toBe('The command crashed.')
        ->and($marker->requestedAt())->toBeNull();
});

it('refuses to run the backup command in production without an archive password and frees the marker', function (): void {
    $kernel = new RecordingKernel;
    $marker = resolve(BackupQueueMarker::class);
    $marker->claim();

    $exception = Attempt::failing(function () use ($kernel): void {
        healthHandleBackupJob(BackupScope::Full, $kernel, new BackupArchiveData(isProduction: true, hasPassword: false));
    }, BackupFailedException::class);

    expect($exception->getMessage())->toContain('SEMS_BACKUP_ARCHIVE_PASSWORD')
        ->and($kernel->calls)->toBe([])
        ->and($marker->requestedAt())->toBeNull();
});

it('runs the backup command when the archive has a password or the environment is not production', function (bool $isProduction, bool $hasPassword): void {
    $kernel = new RecordingKernel;

    healthHandleBackupJob(BackupScope::Full, $kernel, new BackupArchiveData($isProduction, $hasPassword));

    expect($kernel->calls)->toHaveCount(1);
})->with([
    'production with a password' => [true, true],
    'local without a password' => [false, false],
    'local with a password' => [false, true],
]);

it('refuses to queue a backup in production without an archive password and audits nothing', function (BackupScope $scope): void {
    Bus::fake();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: false));

    $exception = Attempt::failing(function () use ($scope): void {
        healthTriggerBackup(Users::actor(Role::JpgAdmin), $scope);
    }, InvalidHealthActionException::class);

    Bus::assertNotDispatched(RunBackupJob::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toHaveKey('errors.backup')
        ->and(json_encode($exception->problemExtensions()))->toContain('SEMS_BACKUP_ARCHIVE_PASSWORD')
        ->and(AuditRows::count('backup.triggered'))->toBe(0)
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();
})->with([BackupScope::Full, BackupScope::Database]);

it('queues a backup in production once the archive has a password', function (): void {
    Bus::fake();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: true));

    healthTriggerBackup(Users::actor(Role::JpgAdmin));

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
});

it('queues a backup outside production without an archive password', function (): void {
    Bus::fake();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: false, hasPassword: false));

    healthTriggerBackup(Users::actor(Role::JpgAdmin));

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
});

it('still audits a denied attempt before it looks at the archive password', function (): void {
    Bus::fake();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: false));

    Attempt::failing(function (): void {
        healthTriggerBackup(Users::actor(Role::SsgOfficer));
    }, ForbiddenException::class);

    expect(AuditRows::count('auth.denied'))->toBe(1);
});

it('queues no scheduled backup in production without an archive password', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: false));

    expect(resolve(RunFrequentBackupAction::class)->execute(ActorData::system()))->toBeFalse()
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();

    Bus::assertNotDispatched(RunBackupJob::class);
});

it('gives the job one try and a ten minute limit', function (): void {
    $job = new RunBackupJob(BackupScope::Full);

    expect($job->tries)->toBe(1)
        ->and($job->timeout)->toBe(600)
        ->and(BackupQueueMarker::HOLD_SECONDS)->toBe(900);
});

it('queues nothing on the schedule while the frequent backup flag is off', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(false));

    expect(resolve(RunFrequentBackupAction::class)->execute(ActorData::system()))->toBeFalse()
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();

    Bus::assertNotDispatched(RunBackupJob::class);
});

it('queues a database backup on the schedule while the frequent flag is on', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));

    expect(resolve(RunFrequentBackupAction::class)->execute(ActorData::system()))->toBeTrue();

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
    Bus::assertDispatched(RunBackupJob::class, static fn (RunBackupJob $job): bool => $job->scope === BackupScope::Database);

    expect(AuditRows::count())->toBe(0);
});

it('skips the scheduled backup while another one is still queued', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));

    expect(resolve(RunFrequentBackupAction::class)->execute(ActorData::system()))->toBeTrue()
        ->and(resolve(RunFrequentBackupAction::class)->execute(ActorData::system()))->toBeFalse();

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
});

it('refuses everyone but the system to run the scheduled backup', function (string $name): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));
    $actor = Users::named($name);

    Attempt::failing(function () use ($actor): void {
        resolve(RunFrequentBackupAction::class)->execute($actor);
    }, ForbiddenException::class);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['reason'])->toBe('health.run_scheduled');

    Bus::assertNotDispatched(RunBackupJob::class);
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge']);

it('queues the scheduled backup from the console command', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));

    $exitCode = Artisan::call('sems:health:backup-frequent');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Queued a database backup.');

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);
});

it('says nothing was queued from the console command while the flag is off', function (): void {
    Bus::fake();
    instance(SettingsReader::class, FixedSettings::frequentBackups(false));

    $exitCode = Artisan::call('sems:health:backup-frequent');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('No backup queued.');

    Bus::assertNotDispatched(RunBackupJob::class);
});
