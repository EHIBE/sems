<?php

declare(strict_types=1);

namespace App\Features\Submissions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidResultException extends ProblemException
{
    public const string DETAIL = 'The result cannot be saved.';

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

    public static function releaseAtRequired(): self
    {
        return self::forField('release_at', 'An approval needs a release time.', 'The result cannot be approved.');
    }

    public static function publicationInFuture(): self
    {
        return self::forField('published_at', 'A result cannot be published at a time that has not come yet.', 'The result cannot be published.');
    }

    public static function resolutionNotAllowed(): self
    {
        return self::forField('status', 'A forfeit report can only be confirmed or dismissed.', 'The forfeit report cannot be resolved.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
