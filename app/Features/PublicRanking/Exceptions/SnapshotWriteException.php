<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use RuntimeException;
use Throwable;

final class SnapshotWriteException extends RuntimeException
{
    public static function directory(string $directory, ?Throwable $previous = null): self
    {
        return new self("The snapshot directory {$directory} cannot be created or written.", 0, $previous);
    }

    public static function temporaryFile(string $directory): self
    {
        return new self("A temporary snapshot file cannot be written in {$directory}.");
    }

    public static function replace(string $path, ?Throwable $previous = null): self
    {
        return new self("The snapshot file {$path} could not be replaced. The previous file is unchanged.", 0, $previous);
    }

    public static function remove(string $path, ?Throwable $previous = null): self
    {
        return new self("The snapshot file {$path} could not be removed.", 0, $previous);
    }

    public static function versionMismatch(int $version): self
    {
        return new self("The snapshot document does not carry version {$version}, so it is not written.");
    }
}
