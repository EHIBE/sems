<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forEditionManagement(): self
    {
        return new self('You are not allowed to manage editions.');
    }

    public static function forTieBreakRules(): self
    {
        return new self('You are not allowed to change the tie-break rules.');
    }

    public static function forOverallScoring(): self
    {
        return new self('You are not allowed to change the overall scoring method.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
