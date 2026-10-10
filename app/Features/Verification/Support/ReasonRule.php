<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Verification\Exceptions\InvalidDecisionException;

final class ReasonRule
{
    public const int REJECT_MINIMUM = 10;

    public const int CORRECT_MINIMUM = 10;

    public const int REOPEN_MINIMUM = 20;

    public const int ANY_MINIMUM = 1;

    public const int MAXIMUM = 1000;

    public const int NOTE_MAXIMUM = 1000;

    public static function required(?string $reason, int $minimum = self::ANY_MINIMUM, string $field = 'reason'): string
    {
        $trimmed = trim($reason ?? '');

        if ($trimmed === '') {
            throw InvalidDecisionException::reasonRequired($field);
        }

        if (mb_strlen($trimmed) < $minimum) {
            throw InvalidDecisionException::reasonTooShort($minimum, $field);
        }

        if (mb_strlen($trimmed) > self::MAXIMUM) {
            throw InvalidDecisionException::reasonTooLong(self::MAXIMUM, $field);
        }

        return $trimmed;
    }

    public static function note(?string $note): string
    {
        $trimmed = trim($note ?? '');

        if ($trimmed === '') {
            throw InvalidDecisionException::noteRequired();
        }

        if (mb_strlen($trimmed) > self::NOTE_MAXIMUM) {
            throw InvalidDecisionException::noteTooLong(self::NOTE_MAXIMUM);
        }

        return $trimmed;
    }
}
