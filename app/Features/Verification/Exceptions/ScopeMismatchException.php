<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ScopeMismatchException extends ProblemException
{
    public static function versionNotInRound(int $versionId, int $roundId): self
    {
        return new self(
            'The result does not belong to that round.',
            ['errors' => ['round' => ['The result does not belong to that round.']], 'version_id' => $versionId, 'round_id' => $roundId],
        );
    }

    public static function versionNotInFinalRanking(int $versionId): self
    {
        return new self(
            'The result is a round result, not the final ranking.',
            ['errors' => ['round' => ['The result is a round result, not the final ranking.']], 'version_id' => $versionId],
        );
    }

    public static function neverReleased(int $versionId): self
    {
        return new self(
            'This event never releases its result to the public page.',
            ['errors' => ['result' => ['This event never releases its result to the public page.']], 'version_id' => $versionId],
        );
    }

    public static function pointerOutsideScope(int $versionId): self
    {
        return new self(
            'The official result of this scope belongs to another event or round.',
            ['errors' => ['result' => ['The official result of this scope belongs to another event or round.']], 'version_id' => $versionId],
        );
    }

    public static function roundNotInEvent(int $roundId, int $eventId): self
    {
        return new self(
            'The round does not belong to the event of the result.',
            ['errors' => ['round' => ['The round does not belong to the event of the result.']], 'round_id' => $roundId, 'event_id' => $eventId],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
