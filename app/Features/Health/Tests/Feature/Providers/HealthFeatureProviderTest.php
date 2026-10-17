<?php

declare(strict_types=1);

use App\Features\Health\Actions\CheckServiceHealthAction;
use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\DTOs\BackupTargetData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\DTOs\RuntimeVersionsData;
use App\Features\Health\Models\Queries\DiskFreeQuery;
use App\Features\Health\Models\Queries\HealthReport;
use App\Features\Health\Policies\HealthPolicy;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('builds the nine cards in the documented order from the real wiring', function (): void {
    $names = array_map(
        static fn (HealthCardData $card): string => $card->name,
        resolve(HealthReport::class)->cards(),
    );

    expect($names)->toBe([
        'Queue depth',
        'Failed jobs',
        'Scheduler',
        'Release lag',
        'Last release run',
        'Reverb',
        'Last backup',
        'Disk free',
        'Versions',
    ]);
});

it('registers the policy that guards the health surface', function (): void {
    expect(Gate::getPolicyFor(HealthCardData::class))->toBeInstanceOf(HealthPolicy::class);
});

it('answers the access matrix probes for every role', function (Role $role, bool $allowed): void {
    $user = Users::with($role);
    $gate = Gate::forUser($user);

    expect($gate->allows('view', HealthCardData::class))->toBe($allowed)
        ->and($gate->allows('retryJob', HealthCardData::class))->toBe($allowed)
        ->and($gate->allows('triggerBackup', HealthCardData::class))->toBe($allowed)
        ->and($gate->allows('runScheduled', HealthCardData::class))->toBeFalse();
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('grants the scheduled ability to the system actor only', function (): void {
    expect(Gate::forUser(ActorData::system())->allows('runScheduled', HealthCardData::class))->toBeTrue()
        ->and(Gate::forUser(ActorData::system())->allows('view', HealthCardData::class))->toBeFalse();
});

it('registers the three console commands', function (): void {
    $commands = array_keys(Artisan::all());

    expect($commands)->toContain('sems:health:heartbeat')
        ->and($commands)->toContain('sems:health:check')
        ->and($commands)->toContain('sems:health:backup-frequent');
});

it('registers the public health route with the read throttle and no authentication', function (): void {
    $route = Route::getRoutes()->getByName('api.health');

    expect($route)->toBeInstanceOf(IlluminateRoute::class);

    $middleware = $route instanceof IlluminateRoute ? $route->gatherMiddleware() : [];

    expect($route?->uri())->toBe('api/v1/health');
    expect($middleware)->toContain('throttle:sems-api-read');
    expect($middleware)->not->toContain('auth:sanctum');
});

it('reads the queue table names from the configuration', function (): void {
    config(['queue.connections.database.table' => 'queued_jobs', 'queue.failed.table' => 'dead_jobs']);

    $tables = resolve(QueueTablesData::class);

    expect($tables->jobs)->toBe('queued_jobs')
        ->and($tables->failedJobs)->toBe('dead_jobs');
});

it('falls back to the framework table names', function (): void {
    $tables = resolve(QueueTablesData::class);

    expect($tables->jobs)->toBe('jobs')
        ->and($tables->failedJobs)->toBe('failed_jobs');
});

it('points the Reverb check at the loopback address when the server binds to every address', function (): void {
    config([
        'reverb.servers.reverb.host' => '0.0.0.0',
        'reverb.servers.reverb.port' => '9000',
        'broadcasting.default' => 'reverb',
    ]);

    $target = resolve(ReverbTargetData::class);

    expect($target->host)->toBe('127.0.0.1')
        ->and($target->port)->toBe(9000)
        ->and($target->isBroadcastDriver)->toBeTrue()
        ->and($target->address())->toBe('127.0.0.1:9000');
});

it('keeps a specific Reverb host and notices another broadcast driver', function (): void {
    config([
        'reverb.servers.reverb.host' => '10.0.0.5',
        'reverb.servers.reverb.port' => 8081,
        'broadcasting.default' => 'null',
    ]);

    $target = resolve(ReverbTargetData::class);

    expect($target->host)->toBe('10.0.0.5')
        ->and($target->port)->toBe(8081)
        ->and($target->isBroadcastDriver)->toBeFalse();
});

it('falls back to the default Reverb port when the configured one is not a number', function (): void {
    config(['reverb.servers.reverb.port' => 'eighty']);

    expect(resolve(ReverbTargetData::class)->port)->toBe(8080);
});

it('reads the backup name and disks from the backup configuration', function (): void {
    config([
        'backup.backup.name' => 'event-site',
        'backup.backup.destination.disks' => ['backups', 'offsite'],
    ]);

    $target = resolve(BackupTargetData::class);

    expect($target->backupName)->toBe('event-site')
        ->and($target->disks)->toBe(['backups', 'offsite'])
        ->and($target->hasOffsiteDisk())->toBeTrue();
});

it('uses the local backup disk when none is configured', function (): void {
    config(['backup.backup.destination.disks' => []]);

    expect(resolve(BackupTargetData::class)->disks)->toBe(['backups']);
});

it('measures the application and storage paths of this installation', function (): void {
    $card = resolve(DiskFreeQuery::class)->card();

    expect($card->detail)->toContain('Application: ')
        ->and($card->detail)->toContain('Storage: ');
});

it('reports the running versions', function (): void {
    $versions = resolve(RuntimeVersionsData::class);

    expect($versions->php)->toBe(PHP_VERSION)
        ->and($versions->laravel)->toBe(app()->version())
        ->and($versions->app)->not->toBe('');
});

it('resolves the public check action from the container', function (): void {
    expect(resolve(CheckServiceHealthAction::class))->toBeInstanceOf(CheckServiceHealthAction::class);
});

it('knows that production without an archive password writes unencrypted archives', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    config(['backup.backup.password' => null]);

    $archive = resolve(BackupArchiveData::class);

    expect($archive->isProduction)->toBeTrue()
        ->and($archive->hasPassword)->toBeFalse()
        ->and($archive->isUnencryptedInProduction())->toBeTrue();
});

it('treats an empty archive password as no password', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    config(['backup.backup.password' => '']);

    expect(resolve(BackupArchiveData::class)->isUnencryptedInProduction())->toBeTrue();
});

it('accepts production with an archive password', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    config(['backup.backup.password' => 'a-long-archive-password']);

    $archive = resolve(BackupArchiveData::class);

    expect($archive->hasPassword)->toBeTrue()
        ->and($archive->isUnencryptedInProduction())->toBeFalse();
});

it('does not insist on an archive password outside production', function (string $environment): void {
    app()->detectEnvironment(static fn (): string => $environment);
    config(['backup.backup.password' => null]);

    $archive = resolve(BackupArchiveData::class);

    expect($archive->isProduction)->toBeFalse()
        ->and($archive->isUnencryptedInProduction())->toBeFalse();
})->with(['local', 'testing', 'staging']);
