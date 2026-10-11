<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class NotFoundException extends ProblemException
{
    public static function for(string $record): self
    {
        return new self("The {$record} was not found.");
    }

    public function problemType(): ProblemType
    {
        return ProblemType::NotFound;
    }
}
