<?php

declare(strict_types=1);

namespace App\Features\Health\Exceptions;

use RuntimeException;

final class BackupFailedException extends RuntimeException
{
    public static function withExitCode(int $exitCode): self
    {
        return new self("The backup command stopped with exit code {$exitCode}. See the application log.");
    }

    public static function notEncrypted(): self
    {
        return new self('The backup was not started because its archive would be written without a password. Set SEMS_BACKUP_ARCHIVE_PASSWORD in the server environment file.');
    }
}
