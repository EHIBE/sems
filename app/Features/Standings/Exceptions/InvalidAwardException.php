<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Features\Standings\Support\PointsText;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidAwardException extends ProblemException
{
    public static function textLength(string $field, int $minimum, int $maximum): self
    {
        return new self("The {$field} must have {$minimum} to {$maximum} characters.", ['rule' => 'length', 'field' => $field, 'minimum' => $minimum, 'maximum' => $maximum]);
    }

    public static function notOneLine(string $field): self
    {
        return new self("The {$field} must be one line of plain text.", ['rule' => 'not_one_line', 'field' => $field]);
    }

    public static function tooManyNames(int $maximum): self
    {
        return new self("An award winner names at most {$maximum} people.", ['rule' => 'too_many_names', 'maximum' => $maximum]);
    }

    public static function pointsOutOfRange(int $maximumTenths): self
    {
        return new self('An award adds 0 to '.PointsText::fromTenths($maximumTenths).' points.', ['rule' => 'points_out_of_range', 'maximum_tenths' => $maximumTenths]);
    }

    public static function eventNotInEdition(int $eventId): self
    {
        return new self('That event is not an event of this edition.', ['rule' => 'event_not_in_edition', 'event_id' => $eventId]);
    }

    public static function duplicateTitle(string $title): self
    {
        return new self("This edition already has an award named {$title}. Give each award its own title, for example with Ginoo or Binibini.", ['rule' => 'duplicate_title']);
    }

    public static function placesOutOfOrder(int $maximumPlaces): self
    {
        return new self("An award has from 1 to {$maximumPlaces} places, and a lower place never gets more points than the place above it.", ['rule' => 'places_out_of_order']);
    }

    public static function segmentsInvalid(): self
    {
        return new self('A Best in award links only segments of its own pageant, each once, with weights from 0.01 that total exactly 100.', ['rule' => 'segments_invalid']);
    }

    public static function placeNotOffered(string $title, int $place): self
    {
        return new self("{$title} has no place {$place}.", ['rule' => 'place_not_offered']);
    }

    public static function teamAlreadyPlaced(string $title): self
    {
        return new self("That team already holds a place in {$title}.", ['rule' => 'team_already_placed']);
    }

    public static function notFound(int $awardId): self
    {
        return new self('That award is not an open award of this edition.', ['rule' => 'not_found', 'award_id' => $awardId]);
    }

    public static function winnerNotFound(int $winnerId): self
    {
        return new self('That award winner is not an active winner of this edition.', ['rule' => 'winner_not_found', 'winner_id' => $winnerId]);
    }

    public static function alreadyHasWinner(string $title): self
    {
        return new self("{$title} already has a winner. Remove it first.", ['rule' => 'already_has_winner']);
    }

    public static function linkedToWinner(): self
    {
        return new self('That addition belongs to an award winner. Remove the winner from the consolidation board instead.', ['rule' => 'linked_to_winner']);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
