<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidTieDecisionException extends ProblemException
{
    public static function reasonTooShort(int $minimum): self
    {
        return new self(
            "The reason must have at least {$minimum} characters.",
            ['rule' => 'reason_too_short', 'minimum' => $minimum],
        );
    }

    public static function reasonTooLong(int $maximum): self
    {
        return new self(
            "The reason may have at most {$maximum} characters.",
            ['rule' => 'reason_too_long', 'maximum' => $maximum],
        );
    }

    public static function tooFewTeams(): self
    {
        return new self('A tie decision needs at least two teams.', ['rule' => 'too_few_teams']);
    }

    public static function duplicateTeam(int $teamId): self
    {
        return new self(
            "Team {$teamId} is named more than once.",
            ['rule' => 'duplicate_team', 'team_id' => $teamId],
        );
    }

    public static function orderIsNotAPermutation(): self
    {
        return new self(
            'The decided order must name each tied team exactly once.',
            ['rule' => 'order_not_a_permutation'],
        );
    }

    public static function notATiedGroup(): self
    {
        return new self(
            'These teams are not a group that is tied in the latest official standings.',
            ['rule' => 'not_a_tied_group'],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
