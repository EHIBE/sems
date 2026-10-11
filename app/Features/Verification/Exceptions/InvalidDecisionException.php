<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidDecisionException extends ProblemException
{
    public const string DETAIL = 'The decision cannot be recorded.';

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors, string $detail = self::DETAIL): self
    {
        return new self($detail, ['errors' => $errors]);
    }

    public static function forField(string $field, string $message, string $detail = self::DETAIL): self
    {
        return self::withErrors([$field => [$message]], $detail);
    }

    public static function reasonRequired(string $field = 'reason'): self
    {
        return self::forField($field, 'A reason is required.');
    }

    public static function reasonTooShort(int $minimum, string $field = 'reason'): self
    {
        return self::forField($field, "The reason needs at least {$minimum} characters.");
    }

    public static function reasonTooLong(int $maximum, string $field = 'reason'): self
    {
        return self::forField($field, "The reason may have at most {$maximum} characters.");
    }

    public static function noteRequired(): self
    {
        return self::forField('note', 'A note cannot be empty.');
    }

    public static function noteTooLong(int $maximum): self
    {
        return self::forField('note', "A note may have at most {$maximum} characters.");
    }

    public static function nothingChanged(): self
    {
        return self::forField('entries', 'Change at least one rank, score or status before correcting.');
    }

    public static function noPhotosToWaive(): self
    {
        return self::forField('photos', 'All expected score-sheet photos have arrived, so there is nothing to waive.');
    }

    public static function alreadyWaived(): self
    {
        return self::forField('photos', 'The photos of this result were already waived.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
