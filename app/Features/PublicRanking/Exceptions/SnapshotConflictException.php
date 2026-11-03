<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Throwable;

final class SnapshotConflictException extends ProblemException
{
    public const string MESSAGE = 'The public ranking was released while saving. Nothing was saved, try again.';

    public static function releasedMeanwhile(int $editionId, ?Throwable $previous = null): self
    {
        return new self(self::MESSAGE, ['edition_id' => $editionId], $previous);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
