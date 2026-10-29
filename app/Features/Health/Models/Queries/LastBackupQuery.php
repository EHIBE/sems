<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\DTOs\BackupDestinationData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class LastBackupQuery
{
    public const string NAME = 'Last backup';

    public const int NIGHTLY_INTERVAL_MINUTES = 1440;

    public const int FREQUENT_INTERVAL_MINUTES = 15;

    private const string UNENCRYPTED = 'Backup archives are written without a password. Set SEMS_BACKUP_ARCHIVE_PASSWORD in the server environment file.';

    public function __construct(
        private BackupDestinationsQuery $destinations,
        private SettingsReader $settings,
        private Clock $clock,
        private DisplayTime $display,
        private BackupArchiveData $archive,
    ) {}

    public function card(): HealthCardData
    {
        $card = $this->measured();

        if (! $this->archive->isUnencryptedInProduction()) {
            return $card;
        }

        return new HealthCardData(self::NAME, 'Not encrypted', HealthStatus::Critical, self::UNENCRYPTED.' '.$card->detail, 'backup archives are written without a password.');
    }

    private function measured(): HealthCardData
    {
        $destinations = $this->destinations->all();

        if ($destinations === []) {
            return new HealthCardData(self::NAME, 'No destination', HealthStatus::Critical, 'No backup disk is configured.', 'no backup disk is configured.');
        }

        $intervalMinutes = $this->settings->boolean(SettingKey::FlagFrequentBackups) ? self::FREQUENT_INTERVAL_MINUTES : self::NIGHTLY_INTERVAL_MINUTES;
        $now = $this->clock->now();
        $detail = $this->detail($destinations, $intervalMinutes, $now);
        $expected = $this->expected($intervalMinutes);
        $hasOneDisk = count($destinations) === 1;

        if (array_any($destinations, static fn (BackupDestinationData $destination): bool => ! $destination->isReachable)) {
            return new HealthCardData(self::NAME, 'Disk unreachable', HealthStatus::Critical, $detail, ($hasOneDisk ? 'the backup disk' : 'a backup disk').' cannot be reached.');
        }

        $oldestNewest = $this->oldestNewest($destinations);

        if (! $oldestNewest instanceof CarbonImmutable) {
            return new HealthCardData(self::NAME, 'No backup found', HealthStatus::Critical, $detail, $hasOneDisk ? 'no backup has run yet.' : 'a backup disk has no backup yet.');
        }

        $status = $this->statusOf($now->getTimestamp() - $oldestNewest->getTimestamp(), $intervalMinutes * 60);

        return new HealthCardData(
            self::NAME,
            $this->display->ago($oldestNewest, $now),
            $status,
            $detail,
            $status === HealthStatus::Ok ? "a new backup is expected {$expected}." : "the newest backup is overdue, one is expected {$expected}.",
        );
    }

    /**
     * @param  array<int, BackupDestinationData>  $destinations
     */
    private function oldestNewest(array $destinations): ?CarbonImmutable
    {
        $oldest = null;

        foreach ($destinations as $destination) {
            if (! $destination->newestAt instanceof CarbonImmutable) {
                return null;
            }

            if (! $oldest instanceof CarbonImmutable || $destination->newestAt->lessThan($oldest)) {
                $oldest = $destination->newestAt;
            }
        }

        return $oldest;
    }

    private function statusOf(int $ageSeconds, int $intervalSeconds): HealthStatus
    {
        return match (true) {
            $ageSeconds * 2 <= $intervalSeconds * 3 => HealthStatus::Ok,
            $ageSeconds <= $intervalSeconds * 3 => HealthStatus::Warning,
            default => HealthStatus::Critical,
        };
    }

    /**
     * @param  array<int, BackupDestinationData>  $destinations
     */
    private function detail(array $destinations, int $intervalMinutes, CarbonImmutable $now): string
    {
        $lines = array_map(fn (BackupDestinationData $destination): string => $this->line($destination, $now), $destinations);
        $expected = $this->expected($intervalMinutes);
        $offsite = count($destinations) > 1 ? '' : ' No off-server disk is configured.';

        return implode(' ', $lines)." Expected {$expected}.{$offsite}";
    }

    private function expected(int $intervalMinutes): string
    {
        return $intervalMinutes === self::FREQUENT_INTERVAL_MINUTES ? 'every 15 minutes' : 'every night';
    }

    private function line(BackupDestinationData $destination, CarbonImmutable $now): string
    {
        if (! $destination->isReachable) {
            return "{$destination->diskName}: unreachable.";
        }

        if (! $destination->newestAt instanceof CarbonImmutable) {
            return "{$destination->diskName}: no backup yet.";
        }

        return "{$destination->diskName}: ".$this->display->ago($destination->newestAt, $now)." ({$destination->backupCount} kept).";
    }
}
