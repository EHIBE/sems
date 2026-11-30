<?php

declare(strict_types=1);

namespace App\Features\Submissions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public const string EDIT_WINDOW_CLOSED = 'edit-window-closed';

    public static function notAllowed(): self
    {
        return new self('You are not allowed to do this with results.');
    }

    public static function editWindowClosed(): self
    {
        return new self(self::EDIT_WINDOW_CLOSED);
    }

    public static function judgedResultsAreAutomatic(): self
    {
        return new self('Results of judged events are produced by the judging tabulation.');
    }

    public static function bracketRankingIsAutomatic(): self
    {
        return new self('The final ranking of a bracket or round robin event is built from its approved matches.');
    }

    public static function pageantRankingIsAutomatic(): self
    {
        return new self('The final ranking of a pageant is built from its approved segment scores.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
