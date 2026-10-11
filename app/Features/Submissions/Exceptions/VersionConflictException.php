<?php

declare(strict_types=1);

namespace App\Features\Submissions\Exceptions;

use App\Features\Submissions\Enums\VersionState;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class VersionConflictException extends ProblemException
{
    public static function scopeTaken(int $versionNumber, VersionState $state): self
    {
        return self::withCurrent('A result for this event and scope is already in review or official.', $versionNumber, $state);
    }

    public static function versionChanged(int $versionNumber, VersionState $state): self
    {
        return self::withCurrent('The result was already changed.', $versionNumber, $state);
    }

    public static function stateNotAllowed(int $versionNumber, VersionState $state): self
    {
        return self::withCurrent('The result is not in a state that allows this change.', $versionNumber, $state);
    }

    public static function alreadyRevised(int $versionNumber, VersionState $state): self
    {
        return self::withCurrent('The result is already being revised.', $versionNumber, $state);
    }

    public static function eventLocked(): self
    {
        return self::notRetryable('The event is locked and takes no new results.');
    }

    public static function editionClosed(): self
    {
        return self::notRetryable('This edition is closed.');
    }

    public static function alreadyResolved(): self
    {
        return self::notRetryable('The forfeit report was already resolved.');
    }

    public static function reportClosed(): self
    {
        return self::notRetryable('The forfeit report no longer takes photos.');
    }

    public static function inProgress(): self
    {
        return new self('The same request is still being processed. Retry shortly.', ['retryable' => true]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }

    private static function notRetryable(string $detail): self
    {
        return new self($detail, ['retryable' => false]);
    }

    private static function withCurrent(string $detail, int $versionNumber, VersionState $state): self
    {
        return new self($detail, ['current' => ['version_number' => $versionNumber, 'state' => $state->value], 'retryable' => false]);
    }
}
