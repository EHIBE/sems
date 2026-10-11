<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class RoundLockedException extends ProblemException
{
    public static function atRevision(int $revision): self
    {
        return new self('This round is locked for you. Ask COA to unlock it.', ['revision' => $revision]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RoundLocked;
    }
}
