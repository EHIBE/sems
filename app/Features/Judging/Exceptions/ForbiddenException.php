<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function to(string $action): self
    {
        return new self("You are not allowed to {$action}.");
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
