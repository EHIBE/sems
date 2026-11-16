<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forRecompute(): self
    {
        return new self('You are not allowed to recompute the standings.');
    }

    public static function forTieDecision(): self
    {
        return new self('You are not allowed to record a tie decision.');
    }

    public static function forDeliberation(): self
    {
        return new self('You are not allowed to run the final deliberation or change its deductions.');
    }

    public static function forAward(): self
    {
        return new self('You are not allowed to record or remove an addition.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
