<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

final class RecordInUseException extends ProblemException
{
    private const array INTEGRITY_SQL_STATES = ['23000', '23503'];

    public static function isCausedBy(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, self::INTEGRITY_SQL_STATES, true)
            && Str::contains(Str::lower($exception->getMessage()), 'foreign key constraint');
    }

    public static function for(string $record, QueryException $previous): self
    {
        return new self(
            "This {$record} is still used by other records and cannot be deleted.",
            ['record' => $record],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
