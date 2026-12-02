<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidPageantRankingException extends ProblemException
{
    public static function weightsDoNotTotal(int $totalHundredths): self
    {
        return new self('The segment weights of the pageant do not total 100.', ['total_hundredths' => $totalHundredths]);
    }

    public static function notAPageant(): self
    {
        return new self('Only a pageant has a crown to break a tie in.');
    }

    public static function tiebreakerSegment(): self
    {
        return new self('Choose a judged segment of this pageant for the tiebreaker, such as the Final Q and A.');
    }

    public static function notATie(): self
    {
        return new self('A tiebreaker opens only for every candidate that shares one place in the crown.');
    }

    public static function tiebreakerPending(): self
    {
        return new self('A tiebreaker of this pageant is still waiting for its approved result. Finish it first.');
    }

    public static function noEntries(): self
    {
        return new self('The pageant has no entries to rank.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
