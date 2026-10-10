<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ResultsWaitingForReleaseException extends ProblemException
{
    public static function waiting(int $editionId, int $count): self
    {
        return new self(self::describe($count), ['edition_id' => $editionId, 'waiting_results' => $count]);
    }

    public static function describe(int $count): string
    {
        $subject = $count === 1 ? '1 approved result is' : "{$count} approved results are";
        $pronoun = $count === 1 ? 'it is' : 'they are';

        return "{$subject} waiting for release, close the edition after {$pronoun} published.";
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
