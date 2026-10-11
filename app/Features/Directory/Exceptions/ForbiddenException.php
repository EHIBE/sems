<?php

declare(strict_types=1);

namespace App\Features\Directory\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public function __construct()
    {
        parent::__construct('You are not allowed to change the directory.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
