<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Exceptions\InvalidJudgingActionException;

final class ReasonText
{
    public static function clean(string $reason): string
    {
        $trimmed = trim($reason);
        $length = mb_strlen($trimmed);

        if ($length < InvalidJudgingActionException::MINIMUM_REASON_LENGTH) {
            throw InvalidJudgingActionException::reasonTooShort();
        }

        if ($length > InvalidJudgingActionException::MAXIMUM_REASON_LENGTH) {
            throw InvalidJudgingActionException::reasonTooLong();
        }

        return $trimmed;
    }
}
