<?php

declare(strict_types=1);

namespace App\Features\Health\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidHealthActionException extends ProblemException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors, string $detail): self
    {
        return new self($detail, ['errors' => $errors]);
    }

    public static function backupAlreadyQueued(): self
    {
        return self::withErrors(
            ['backup' => ['A backup is already queued or running. Wait for it to finish before starting another.']],
            'The backup cannot be started.',
        );
    }

    public static function backupNotEncrypted(): self
    {
        return self::withErrors(
            ['backup' => ['The archive would be written without a password. Set SEMS_BACKUP_ARCHIVE_PASSWORD in the server environment file, then start the backup again.']],
            'The backup cannot be started.',
        );
    }

    public static function retryDidNotRun(): self
    {
        return self::withErrors(
            ['job' => ['The job could not be put back on the queue. It is still in the failed jobs list.']],
            'The failed job cannot be retried.',
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
