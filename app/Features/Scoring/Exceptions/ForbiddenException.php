<?php

declare(strict_types=1);

namespace App\Features\Scoring\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forRounds(): self
    {
        return new self('You are not allowed to change rounds.');
    }

    public static function forLeagueTie(): self
    {
        return new self('Only COA can settle a league tie.');
    }

    public static function forTiebreaker(): self
    {
        return new self('Only COA can open a tiebreaker round.');
    }

    public static function forDeletion(): self
    {
        return new self('You are not allowed to delete rounds.');
    }

    public static function forOfficialVersion(): self
    {
        return new self('You are not allowed to set the official version of a round.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
