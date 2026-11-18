<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Features\Standings\Support\PointsText;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidAdditionException extends ProblemException
{
    public static function titleTooShort(int $minimum): self
    {
        return new self("The title must have at least {$minimum} characters.", ['rule' => 'title_too_short', 'minimum' => $minimum]);
    }

    public static function titleTooLong(int $maximum): self
    {
        return new self("The title may have at most {$maximum} characters.", ['rule' => 'title_too_long', 'maximum' => $maximum]);
    }

    public static function amountNotPositive(): self
    {
        return new self('An addition must be more than 0 points.', ['rule' => 'amount_not_positive']);
    }

    public static function amountTooLarge(int $maximumTenths): self
    {
        return new self('An addition may be at most '.PointsText::fromTenths($maximumTenths).' points.', ['rule' => 'amount_too_large', 'maximum_tenths' => $maximumTenths]);
    }

    public static function placeNotPositive(): self
    {
        return new self('A place must be 1 or more.', ['rule' => 'place_not_positive']);
    }

    public static function noteTooLong(int $maximum): self
    {
        return new self("The note may have at most {$maximum} characters.", ['rule' => 'note_too_long', 'maximum' => $maximum]);
    }

    public static function eventNotInEdition(int $eventId): self
    {
        return new self('That event is not an event of this edition.', ['rule' => 'event_not_in_edition', 'event_id' => $eventId]);
    }

    public static function teamNotInEdition(int $teamId): self
    {
        return new self('That team has no entry in a scored event of this edition.', ['rule' => 'team_not_in_edition', 'team_id' => $teamId]);
    }

    public static function teamNotRanked(int $eventId, int $teamId): self
    {
        return new self('That team has no place in the official result of that event.', ['rule' => 'team_not_ranked', 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public static function dayOutsideEdition(string $startsOn, string $endsOn): self
    {
        return new self("The day must be a date from {$startsOn} to {$endsOn}.", ['rule' => 'day_outside_edition', 'starts_on' => $startsOn, 'ends_on' => $endsOn]);
    }

    public static function dayInFuture(string $today): self
    {
        return new self("The day cannot be after today ({$today}).", ['rule' => 'day_in_future', 'today' => $today]);
    }

    public static function duplicate(int $teamId, string $awardedOn): self
    {
        return new self('That team already has an active addition with this title on this day.', ['rule' => 'duplicate', 'team_id' => $teamId, 'awarded_on' => $awardedOn]);
    }

    public static function emptyRanking(): self
    {
        return new self('A ranking needs at least one team.', ['rule' => 'empty_ranking']);
    }

    public static function teamRankedTwice(int $teamId): self
    {
        return new self('A team may appear only once in a ranking.', ['rule' => 'team_ranked_twice', 'team_id' => $teamId]);
    }

    public static function notFound(int $additionId): self
    {
        return new self('That addition is not an active addition of this edition.', ['rule' => 'not_found', 'addition_id' => $additionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
