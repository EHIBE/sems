<?php

declare(strict_types=1);

namespace App\Features\Scoring\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

final class InvalidRoundException extends ProblemException
{
    public const int NAME_MAX_LENGTH = 255;

    public const int SEQUENCE_MAX = 65535;

    public const int WEIGHT_MAX = 100;

    public static function invalidField(string $field): self
    {
        return new self("The round field {$field} is missing or not valid.", ['field' => $field]);
    }

    public static function weightOutOfRange(int $weight): self
    {
        return new self("The round weight {$weight} must be a whole percent from 1 to 100.", ['field' => 'weight']);
    }

    public static function eventNotInCurrentEdition(int $eventId): self
    {
        return new self('The event of this round is not part of the current edition.', ['field' => 'event_id', 'event_id' => $eventId]);
    }

    public static function pageantHasNoRounds(): self
    {
        return new self('A pageant has no rounds of its own. Add the rounds to its segments.', ['field' => 'event_id']);
    }

    public static function eventCannotChange(): self
    {
        return new self('A round cannot be moved to another event.', ['field' => 'event_id']);
    }

    public static function kindLocked(int $roundId): self
    {
        return new self('The kind of a round cannot change once its event has results.', ['field' => 'kind', 'round_id' => $roundId]);
    }

    public static function tiebreakerNeedsJudges(): self
    {
        return new self('A tiebreaker round needs a judged event, so its judges can score it.', ['field' => 'event_id']);
    }

    public static function tiebreakerEntries(): self
    {
        return new self('A tiebreaker round needs two or more different entries of its event.', ['field' => 'entry_order']);
    }

    public static function tiebreakerPending(): self
    {
        return new self('A tiebreaker round of this event is still waiting for its approved result. Finish it first.', ['field' => 'round']);
    }

    public static function tiebreakerLocked(int $roundId): self
    {
        return new self('A tiebreaker round keeps its tied entries. COA opens a new one when needed.', ['field' => 'round', 'round_id' => $roundId]);
    }

    public static function nameRequired(): self
    {
        return new self('The round needs a name.', ['field' => 'name']);
    }

    public static function nameTooLong(): self
    {
        return new self('The round name may have at most '.self::NAME_MAX_LENGTH.' characters.', ['field' => 'name']);
    }

    public static function sequenceOutOfRange(int $sequence): self
    {
        return new self(
            'The round sequence must be a whole number from 1 to '.self::SEQUENCE_MAX.'.',
            ['field' => 'sequence', 'sequence' => $sequence],
        );
    }

    public static function sequenceTaken(int $sequence, UniqueConstraintViolationException $previous): self
    {
        return new self(
            "Another round of this event already has sequence {$sequence}.",
            ['field' => 'sequence', 'sequence' => $sequence],
            $previous,
        );
    }

    public static function duplicateEntry(int $entryId): self
    {
        return new self(
            "Entry {$entryId} appears more than once in the performance order.",
            ['field' => 'entry_order', 'entry_id' => $entryId],
        );
    }

    public static function foreignEntry(int $entryId, int $eventId): self
    {
        return new self(
            "Entry {$entryId} does not belong to this event.",
            ['field' => 'entry_order', 'entry_id' => $entryId, 'event_id' => $eventId],
        );
    }

    public static function formatLocked(int $roundId): self
    {
        return new self('The format of a round cannot change once the round has a result.', ['field' => 'format', 'round_id' => $roundId]);
    }

    public static function judgedRoundIsRanked(): self
    {
        return new self('A judged round ranks its entries, so it cannot be a match.', ['field' => 'format']);
    }

    public static function matchNeedsTwoSides(): self
    {
        return new self('A match needs side 1 and side 2.', ['field' => 'side_1']);
    }

    public static function sidesOnlyForMatch(): self
    {
        return new self('Only a match has sides.', ['field' => 'format']);
    }

    public static function sameSideTwice(int $side): self
    {
        return new self('The same team or source cannot play on both sides of a match.', ['field' => 'side_'.$side]);
    }

    public static function foreignSideEntry(int $side, int $entryId): self
    {
        return new self("Entry {$entryId} does not belong to this event.", ['field' => 'side_'.$side, 'entry_id' => $entryId]);
    }

    public static function sourceNotEarlier(int $side, int $sourceRoundId): self
    {
        return new self(
            'A side can only take the winner or loser of an earlier round of the same event.',
            ['field' => 'side_'.$side, 'source_round_id' => $sourceRoundId],
        );
    }

    public static function dependentNotLater(int $dependentRoundId): self
    {
        return new self(
            'A later round takes its team from this round, so this round must keep a lower sequence than that round.',
            ['field' => 'sequence', 'round_id' => $dependentRoundId],
        );
    }

    public static function sidesLocked(int $roundId): self
    {
        return new self('The sides of a match cannot change once the match has a result.', ['field' => 'side_1', 'round_id' => $roundId]);
    }

    public static function endWithoutStart(): self
    {
        return new self('Set the start time before the end time.', ['field' => 'starts_at']);
    }

    public static function overlaps(int $roundId): self
    {
        return new self('Another round of this event is at the same venue at that time.', ['field' => 'starts_at', 'round_id' => $roundId]);
    }

    public static function unknownVersion(int $versionId, QueryException $previous): self
    {
        return new self(
            'The result version does not exist.',
            ['field' => 'official_version_id', 'version_id' => $versionId],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
