<?php

declare(strict_types=1);

namespace App\Features\Accounts\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidCredentialsException extends ProblemException
{
    public function __construct()
    {
        parent::__construct('The credentials are invalid.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Unauthenticated;
    }
}
