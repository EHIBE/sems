<?php

declare(strict_types=1);

namespace App\Features\Health\Jobs;

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Exceptions\BackupFailedException;
use App\Features\Health\Support\BackupQueueMarker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Psr\Log\LoggerInterface;

final class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public const int ALREADY_RUNNING_EXIT_CODE = 75;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly BackupScope $scope) {}

    public function handle(Kernel $artisan, BackupQueueMarker $marker, BackupArchiveData $archive, LoggerInterface $logger): void
    {
        try {
            $exitCode = $this->run($artisan, $archive);
        } finally {
            $marker->release();
        }

        if ($exitCode === self::ALREADY_RUNNING_EXIT_CODE) {
            $logger->warning('Backup skipped: another backup is already running.', ['scope' => $this->scope->value]);

            return;
        }

        if ($exitCode !== 0) {
            throw BackupFailedException::withExitCode($exitCode);
        }
    }

    private function run(Kernel $artisan, BackupArchiveData $archive): int
    {
        if ($archive->isUnencryptedInProduction()) {
            throw BackupFailedException::notEncrypted();
        }

        return $artisan->call('backup:run', $this->arguments());
    }

    /**
     * @return array<string, bool|int>
     */
    private function arguments(): array
    {
        $arguments = ['--isolated' => self::ALREADY_RUNNING_EXIT_CODE];

        return $this->scope === BackupScope::Database ? ['--only-db' => true, ...$arguments] : $arguments;
    }
}
