<?php

declare(strict_types=1);

namespace App\Features\Directory\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\UniqueConstraintViolationException;

final class DuplicateRecordException extends ProblemException
{
    public static function for(string $record, string $field, UniqueConstraintViolationException $previous): self
    {
        return new self(
            "A {$record} with this {$field} already exists.",
            ['record' => $record, 'field' => $field],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
