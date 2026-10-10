<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidScoresException extends ProblemException
{
    public const string DETAIL = 'The scores cannot be saved.';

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

    public static function incomplete(int $missing): self
    {
        return self::forField(
            'scores',
            $missing === 1 ? 'One score is still missing.' : "{$missing} scores are still missing.",
            'The round cannot be locked yet.',
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
