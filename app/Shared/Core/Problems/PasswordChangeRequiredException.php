<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

final class PasswordChangeRequiredException extends ProblemException
{
    public function __construct()
    {
        parent::__construct('password-change-required');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
