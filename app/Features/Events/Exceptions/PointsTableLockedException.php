<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class PointsTableLockedException extends ProblemException
{
    public const string MESSAGE = 'Result already approved';

    public static function forEvent(int $eventId): self
    {
        return new self(self::MESSAGE, ['event_id' => $eventId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
