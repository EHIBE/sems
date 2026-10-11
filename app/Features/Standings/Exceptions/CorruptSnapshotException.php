<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class CorruptSnapshotException extends ProblemException
{
    public static function missing(string $path): self
    {
        return new self(
            "The stored standings are damaged: {$path} is missing or has the wrong type.",
            ['rule' => 'snapshot_shape', 'path' => $path],
        );
    }

    public static function unsupportedVersion(int $version): self
    {
        return new self(
            "The stored standings use schema version {$version}, which this release cannot read.",
            ['rule' => 'snapshot_version', 'schema_version' => $version],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ServerError;
    }
}
