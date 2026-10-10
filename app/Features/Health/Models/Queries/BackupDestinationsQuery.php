<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\BackupDestinationData;
use App\Features\Health\DTOs\BackupTargetData;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use InvalidArgumentException;
use Spatie\Backup\Tasks\Backup\BackupJob;

final readonly class BackupDestinationsQuery
{
    public function __construct(
        private Factory $filesystems,
        private BackupTargetData $target,
    ) {}

    /**
     * @return array<int, BackupDestinationData>
     */
    public function all(): array
    {
        return array_map($this->inspect(...), $this->target->disks);
    }

    private function inspect(string $diskName): BackupDestinationData
    {
        try {
            $disk = $this->filesystems->disk($diskName);
            $archives = array_values(array_filter(
                $disk->allFiles($this->target->backupName),
                static fn (string $path): bool => str_ends_with($path, '.zip'),
            ));

            return new BackupDestinationData($diskName, true, $this->newest($disk, $archives), count($archives));
        } catch (Exception) {
            return BackupDestinationData::unreachable($diskName);
        }
    }

    /**
     * @param  array<int, string>  $archives
     */
    private function newest(Filesystem $disk, array $archives): ?CarbonImmutable
    {
        $newest = null;

        foreach ($archives as $archive) {
            $moment = $this->momentOf($disk, $archive);

            if (! $newest instanceof CarbonImmutable || $moment->greaterThan($newest)) {
                $newest = $moment;
            }
        }

        return $newest;
    }

    private function momentOf(Filesystem $disk, string $archive): CarbonImmutable
    {
        try {
            $moment = CarbonImmutable::createFromFormat(BackupJob::FILENAME_FORMAT, basename($archive), 'UTC');
        } catch (InvalidArgumentException) {
            $moment = false;
        }

        return $moment instanceof CarbonImmutable ? $moment : CarbonImmutable::createFromTimestampUTC($disk->lastModified($archive));
    }
}
