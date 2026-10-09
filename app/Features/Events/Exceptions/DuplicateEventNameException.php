<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\UniqueConstraintViolationException;

final class DuplicateEventNameException extends ProblemException
{
    public static function inEdition(?UniqueConstraintViolationException $previous = null): self
    {
        return new self(
            'An event with this name already exists in this edition.',
            ['errors' => ['name' => ['An event with this name already exists in this edition.']]],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
