<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class SnapshotNotReleasedException extends ProblemException
{
    public static function yet(): self
    {
        return new self('Standings will appear after the first verified result is released.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::NotFound;
    }
}
