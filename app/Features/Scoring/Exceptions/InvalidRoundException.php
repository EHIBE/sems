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

    public static function invalidField(string $field): self
    {
        return new self("The round field {$field} is missing or not valid.", ['field' => $field]);
    }

    public static function eventNotInCurrentEdition(int $eventId): self
    {
        return new self('The event of this round is not part of the current edition.', ['field' => 'event_id', 'event_id' => $eventId]);
    }

    public static function eventCannotChange(): self
    {
        return new self('A round cannot be moved to another event.', ['field' => 'event_id']);
    }

    public static function kindLocked(int $roundId): self
    {
        return new self('The kind of a round cannot change once its event has results.', ['field' => 'kind', 'round_id' => $roundId]);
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
