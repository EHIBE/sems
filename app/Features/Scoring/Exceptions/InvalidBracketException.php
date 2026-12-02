<?php

declare(strict_types=1);

namespace App\Features\Scoring\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\UniqueConstraintViolationException;

final class InvalidBracketException extends ProblemException
{
    public const int MIN_ENTRIES = 2;

    public const int MAX_ENTRIES = 64;

    public static function entryCount(int $count): self
    {
        return new self(
            'A bracket needs '.self::MIN_ENTRIES.' to '.self::MAX_ENTRIES.' teams, and this one has '.$count.'.',
            ['field' => 'seeding', 'count' => $count],
        );
    }

    public static function seedingNotEntries(): self
    {
        return new self('The seeding must list every active team of this event exactly once.', ['field' => 'seeding']);
    }

    public static function notGenerated(string $eventName): self
    {
        return new self("{$eventName} uses Final ranking only, so it has no bracket to build. Choose a competition format on the event first.", ['field' => 'competition_format']);
    }

    public static function judgedEvent(string $eventName): self
    {
        return new self("{$eventName} is judged, so its teams are ranked and no bracket is built.", ['field' => 'competition_format']);
    }

    public static function hasResults(string $eventName): self
    {
        return new self("{$eventName} already has results. Its bracket can no longer be rebuilt.", ['field' => 'event_id']);
    }

    public static function rebuiltMeanwhile(string $eventName, UniqueConstraintViolationException $previous): self
    {
        return new self("The bracket of {$eventName} was just built by someone else. Reload the page to see it.", ['field' => 'event_id'], $previous);
    }

    public static function tooManyRounds(string $eventName): self
    {
        return new self("{$eventName} has no room for this many rounds. Renumber its hand-made rounds to lower sequences first.", ['field' => 'sequence']);
    }

    public static function structureLocked(int $roundId): self
    {
        return new self('This match belongs to a generated bracket. Its format, sides and place in the bracket change only when the bracket is rebuilt.', ['field' => 'sides', 'round_id' => $roundId]);
    }

    public static function slotNotInBracket(): self
    {
        return new self('Pick two teams that play in the first round of this bracket.', ['field' => 'event_entry_id']);
    }

    public static function slotsLocked(string $eventName): self
    {
        return new self("{$eventName} already has results, so its opening matchups can no longer change.", ['field' => 'event_entry_id']);
    }

    public static function noLeagueTie(string $eventName): self
    {
        return new self("The final of {$eventName} is not waiting for a league tie.", ['field' => 'event_id']);
    }

    public static function leagueTieChoice(): self
    {
        return new self('Pick two different teams from the tied league ranks, including every team that is certain to play the final.', ['field' => 'finalists']);
    }

    public static function leagueTieReason(): self
    {
        return new self('Give a reason of 1 to 500 characters for the league tie decision.', ['field' => 'reason']);
    }

    public static function drawInElimination(): self
    {
        return new self('An elimination match needs a winner. Enter who won, or a walkover.', ['field' => 'entries']);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
