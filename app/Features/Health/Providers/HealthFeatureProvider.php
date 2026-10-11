<?php

declare(strict_types=1);

namespace App\Features\Health\Providers;

use App\Features\Health\Console\CheckHealthCommand;
use App\Features\Health\Console\RecordHeartbeatCommand;
use App\Features\Health\Console\RunFrequentBackupCommand;
use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\DTOs\BackupTargetData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\DTOs\RuntimeVersionsData;
use App\Features\Health\Listeners\RecordReleaseCompleted;
use App\Features\Health\Listeners\RecordStandingsRecomputed;
use App\Features\Health\Models\Queries\DiskFreeQuery;
use App\Features\Health\Policies\HealthPolicy;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Standings\Events\StandingsRecomputed;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\RateLimiters;
use Composer\InstalledVersions;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class HealthFeatureProvider extends ServiceProvider
{
    private const string WILDCARD_HOST = '0.0.0.0';

    private const string LOOPBACK_HOST = '127.0.0.1';

    public function register(): void
    {
        $this->app->singleton(QueueTablesData::class, fn (): QueueTablesData => new QueueTablesData(
            $this->configString('queue.connections.database.table', 'jobs'),
            $this->configString('queue.failed.table', 'failed_jobs'),
        ));

        $this->app->singleton(ReverbTargetData::class, fn (): ReverbTargetData => new ReverbTargetData(
            $this->reverbHost(),
            $this->reverbPort(),
            $this->configString('broadcasting.default', 'null') === 'reverb',
        ));

        $this->app->singleton(BackupTargetData::class, fn (): BackupTargetData => new BackupTargetData(
            $this->configString('backup.backup.name', 'trackbase-uss'),
            $this->backupDisks(),
        ));

        $this->app->bind(BackupArchiveData::class, fn (Application $app): BackupArchiveData => new BackupArchiveData(
            $app->environment('production') === true,
            $this->configString('backup.backup.password', '') !== '',
        ));

        $this->app->singleton(RuntimeVersionsData::class, static fn (Application $app): RuntimeVersionsData => new RuntimeVersionsData(
            PHP_VERSION,
            $app->version(),
            InstalledVersions::getRootPackage()['pretty_version'],
        ));

        $this->app->bind(DiskFreeQuery::class, static fn (Application $app): DiskFreeQuery => new DiskFreeQuery([
            'Application' => $app->basePath(),
            'Storage' => $app->storagePath(),
        ]));
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $gate->policy(HealthCardData::class, HealthPolicy::class);

        $events->listen(ReleaseCompleted::class, RecordReleaseCompleted::class);
        $events->listen(StandingsRecomputed::class, RecordStandingsRecomputed::class);

        $this->commands([RecordHeartbeatCommand::class, CheckHealthCommand::class, RunFrequentBackupCommand::class]);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php', ['throttle:'.RateLimiters::API_READ]);
    }

    private function configString(string $key, string $default): string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private function reverbHost(): string
    {
        $host = $this->configString('reverb.servers.reverb.host', self::LOOPBACK_HOST);

        return in_array($host, [self::WILDCARD_HOST, '::'], true) ? self::LOOPBACK_HOST : $host;
    }

    private function reverbPort(): int
    {
        $port = config('reverb.servers.reverb.port');

        return is_numeric($port) && (int) $port > 0 ? (int) $port : 8080;
    }

    /**
     * @return array<int, string>
     */
    private function backupDisks(): array
    {
        $configured = config('backup.backup.destination.disks');
        $disks = [];

        foreach (is_array($configured) ? $configured : [] as $disk) {
            if (is_string($disk) && $disk !== '') {
                $disks[] = $disk;
            }
        }

        return $disks === [] ? ['backups'] : $disks;
    }
}
