<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidPointsTableException extends ProblemException
{
    public static function unreadable(): self
    {
        return self::because('Points must be numbers from 0 with at most one decimal place.');
    }

    public static function negative(): self
    {
        return self::because('Points cannot be negative.');
    }

    public static function tooLarge(): self
    {
        return self::because('Points cannot be larger than 99999.9.');
    }

    public static function tooManyRanks(): self
    {
        return self::because('A points table can have at most 100 ranks.');
    }

    public static function duplicateRank(): self
    {
        return self::because('Each rank can appear only once.');
    }

    public static function ranksNotContiguous(): self
    {
        return self::because('Ranks must be contiguous from 1.');
    }

    public static function pointsIncrease(): self
    {
        return self::because('Points must not increase as the rank gets worse.');
    }

    public static function eventNotScored(): self
    {
        return self::because('An event that is not scored cannot have a points table.');
    }

    public static function sourceEmpty(): self
    {
        return self::because('The event to copy from has no points table.');
    }

    private static function because(string $message): self
    {
        return new self($message, ['errors' => ['points_table' => [$message]]]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
