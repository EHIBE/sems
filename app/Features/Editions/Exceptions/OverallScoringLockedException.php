<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class OverallScoringLockedException extends ProblemException
{
    public const string MESSAGE = 'The overall scoring method and weights are locked because a result of this edition is approved.';

    public static function forEdition(int $editionId): self
    {
        return new self(self::MESSAGE, ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
