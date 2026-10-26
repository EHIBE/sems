<?php

declare(strict_types=1);

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\DTOs\BackupDestinationData;
use App\Features\Health\DTOs\BackupTargetData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\BackupDestinationsQuery;
use App\Features\Health\Models\Queries\LastBackupQuery;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<int, string>  $disks
 */
function healthBackupTarget(array $disks): BackupTargetData
{
    foreach ($disks as $disk) {
        Storage::fake($disk);
    }

    return new BackupTargetData('sems', $disks);
}

function healthBackupFile(string $disk, int $secondsAgo): void
{
    Storage::disk($disk)->put('sems/'.HealthWorld::ago($secondsAgo)->format('Y-m-d-H-i-s').'.zip', 'zip');
}

function healthBackupDestinations(BackupTargetData $target): BackupDestinationsQuery
{
    return new BackupDestinationsQuery(resolve(Factory::class), $target);
}

function healthLastBackupCard(BackupTargetData $target, ?SettingsReader $settings = null, ?BackupArchiveData $archive = null): HealthCardData
{
    return new LastBackupQuery(
        healthBackupDestinations($target),
        $settings ?? new FixedSettings,
        HealthWorld::clock(),
        HealthWorld::display(),
        $archive ?? new BackupArchiveData(isProduction: false, hasPassword: false),
    )->card();
}

it('lists the newest backup and the count of a disk', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 7200);
    healthBackupFile('backups', 600);
    healthBackupFile('backups', 86400);

    $destinations = healthBackupDestinations($target)->all();

    expect($destinations)->toHaveCount(1)
        ->and($destinations[0]->diskName)->toBe('backups')
        ->and($destinations[0]->isReachable)->toBeTrue()
        ->and($destinations[0]->backupCount)->toBe(3)
        ->and($destinations[0]->newestAt?->equalTo(HealthWorld::ago(600)))->toBeTrue();
});

it('reads the time of an archive that does not follow the naming format from the file itself', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 86400);
    Storage::disk('backups')->put('sems/manual-copy.zip', 'zip');
    touch(Storage::disk('backups')->path('sems/manual-copy.zip'), HealthWorld::ago(1200)->getTimestamp());

    $destinations = healthBackupDestinations($target)->all();

    expect($destinations[0]->backupCount)->toBe(2)
        ->and($destinations[0]->newestAt?->equalTo(HealthWorld::ago(1200)))->toBeTrue();
});

it('finds archives kept in a sub folder of the backup name', function (): void {
    $target = healthBackupTarget(['backups']);
    Storage::disk('backups')->put('sems/2026-12-14-05-00-00/2026-12-14-05-00-00.zip', 'zip');

    $destinations = healthBackupDestinations($target)->all();

    expect($destinations[0]->backupCount)->toBe(1);
});

it('reports an empty disk as reachable with no backup', function (): void {
    $destinations = healthBackupDestinations(healthBackupTarget(['backups']))->all();

    expect($destinations[0]->isReachable)->toBeTrue()
        ->and($destinations[0]->newestAt)->toBeNull()
        ->and($destinations[0]->backupCount)->toBe(0);
});

it('ignores files that are not backup archives', function (): void {
    $target = healthBackupTarget(['backups']);
    Storage::disk('backups')->put('sems/notes.txt', 'not a backup');
    healthBackupFile('backups', 300);

    $destinations = healthBackupDestinations($target)->all();

    expect($destinations[0]->backupCount)->toBe(1);
});

it('reports a disk that is not configured as unreachable', function (): void {
    $destinations = healthBackupDestinations(new BackupTargetData('sems', ['no-such-disk']))->all();

    expect($destinations)->toEqual([BackupDestinationData::unreachable('no-such-disk')]);
});

it('lists every configured disk in order', function (): void {
    $target = healthBackupTarget(['backups', 'offsite']);
    healthBackupFile('offsite', 900);

    $destinations = healthBackupDestinations($target)->all();

    expect(array_map(static fn (BackupDestinationData $destination): string => $destination->diskName, $destinations))->toBe(['backups', 'offsite'])
        ->and($destinations[0]->newestAt)->toBeNull()
        ->and($destinations[1]->newestAt?->equalTo(HealthWorld::ago(900)))->toBeTrue();
});

it('judges a nightly backup against a day and a half and three days', function (int $ageSeconds, HealthStatus $expected): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', $ageSeconds);

    $card = healthLastBackupCard($target);

    expect($card->name)->toBe('Last backup')
        ->and($card->status)->toBe($expected)
        ->and($card->detail)->toContain('Expected every night.');
})->with([
    'a fresh backup' => [600, HealthStatus::Ok],
    'exactly a day and a half' => [129600, HealthStatus::Ok],
    'one second over a day and a half' => [129601, HealthStatus::Warning],
    'exactly three days' => [259200, HealthStatus::Warning],
    'one second over three days' => [259201, HealthStatus::Critical],
]);

it('judges a frequent backup against its fifteen minute rhythm', function (int $ageSeconds, HealthStatus $expected): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', $ageSeconds);

    $card = healthLastBackupCard($target, FixedSettings::frequentBackups(true));

    expect($card->status)->toBe($expected)
        ->and($card->detail)->toContain('Expected every 15 minutes.');
})->with([
    'a fresh backup' => [120, HealthStatus::Ok],
    'exactly a rhythm and a half' => [1350, HealthStatus::Ok],
    'one second over a rhythm and a half' => [1351, HealthStatus::Warning],
    'exactly three rhythms' => [2700, HealthStatus::Warning],
    'one second over three rhythms' => [2701, HealthStatus::Critical],
]);

it('shows how long ago the backup ran and what is kept', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 1800);

    $card = healthLastBackupCard($target);

    expect($card->value)->toBe('30 minutes ago')
        ->and($card->detail)->toContain('backups: 30 minutes ago (1 kept).')
        ->and($card->summary)->toBe('a new backup is expected every night.');
});

it('sums up an overdue backup in plain words', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 259201);

    expect(healthLastBackupCard($target)->summary)->toBe('the newest backup is overdue, one is expected every night.');
});

it('is critical when no backup exists', function (): void {
    $card = healthLastBackupCard(healthBackupTarget(['backups']));

    expect($card->value)->toBe('No backup found')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('backups: no backup yet.')
        ->and($card->summary)->toBe('no backup has run yet.');
});

it('is critical when a disk cannot be reached', function (): void {
    healthBackupTarget(['backups']);
    healthBackupFile('backups', 60);

    $card = healthLastBackupCard(new BackupTargetData('sems', ['backups', 'no-such-disk']));

    expect($card->value)->toBe('Disk unreachable')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('no-such-disk: unreachable.')
        ->and($card->summary)->toBe('a backup disk cannot be reached.');
});

it('knows whether an off-server disk is configured', function (): void {
    expect(new BackupTargetData('sems', ['backups'])->hasOffsiteDisk())->toBeFalse()
        ->and(new BackupTargetData('sems', ['backups', 'offsite'])->hasOffsiteDisk())->toBeTrue();
});

it('is critical when no backup disk is configured', function (): void {
    $card = healthLastBackupCard(new BackupTargetData('sems', []));

    expect($card->value)->toBe('No destination')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->summary)->toBe('no backup disk is configured.');
});

it('judges the oldest newest backup across the local and the off-server disk', function (): void {
    $target = healthBackupTarget(['backups', 'offsite']);
    healthBackupFile('backups', 300);
    healthBackupFile('offsite', 1200);

    $card = healthLastBackupCard($target, FixedSettings::frequentBackups(true));

    expect($card->value)->toBe('20 minutes ago')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('backups: 5 minutes ago')
        ->and($card->detail)->toContain('offsite: 20 minutes ago')
        ->and($card->detail)->not->toContain('No off-server disk');
});

it('is critical when the off-server disk has no backup although the local disk has', function (): void {
    $target = healthBackupTarget(['backups', 'offsite']);
    healthBackupFile('backups', 300);

    $card = healthLastBackupCard($target);

    expect($card->value)->toBe('No backup found')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('offsite: no backup yet.')
        ->and($card->summary)->toBe('a backup disk has no backup yet.');
});

it('says when only the local disk receives backups', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 300);

    $card = healthLastBackupCard($target);

    expect($card->detail)->toContain('No off-server disk is configured.');
});

it('is critical and says so plainly when production would write archives without a password', function (): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 600);

    $card = healthLastBackupCard($target, archive: new BackupArchiveData(isProduction: true, hasPassword: false));

    expect($card->name)->toBe('Last backup')
        ->and($card->value)->toBe('Not encrypted')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('Backup archives are written without a password.')
        ->and($card->detail)->toContain('SEMS_BACKUP_ARCHIVE_PASSWORD')
        ->and($card->detail)->toContain('backups: 10 minutes ago (1 kept).');
});

it('is critical for a missing password even when no backup exists yet', function (): void {
    $card = healthLastBackupCard(
        healthBackupTarget(['backups']),
        archive: new BackupArchiveData(isProduction: true, hasPassword: false),
    );

    expect($card->value)->toBe('Not encrypted')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('backups: no backup yet.')
        ->and($card->summary)->toBe('backup archives are written without a password.');
});

it('does not flag the archive password outside production or once a password is set', function (bool $isProduction, bool $hasPassword): void {
    $target = healthBackupTarget(['backups']);
    healthBackupFile('backups', 600);

    $card = healthLastBackupCard($target, archive: new BackupArchiveData($isProduction, $hasPassword));

    expect($card->value)->toBe('10 minutes ago')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->not->toContain('SEMS_BACKUP_ARCHIVE_PASSWORD');
})->with([
    'local without a password' => [false, false],
    'local with a password' => [false, true],
    'production with a password' => [true, true],
]);
