<?php

declare(strict_types=1);

namespace App\Shared\Core\Exceptions;

use LogicException;

final class ImmutableRecordException extends LogicException
{
    public static function for(string $record): self
    {
        return new self("{$record} is append-only and cannot be changed or deleted.");
    }
}
