<?php

declare(strict_types=1);

namespace App\Features\Scoring\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidRankingException extends ProblemException
{
    public static function duplicateEntry(int $entryId): self
    {
        return new self(
            "Entry {$entryId} appears more than once in the ranking.",
            ['rule' => 'duplicate_entry', 'entry_id' => $entryId],
        );
    }

    public static function missingRank(int $entryId): self
    {
        return new self(
            "Competing entry {$entryId} has no rank.",
            ['rule' => 'missing_rank', 'entry_id' => $entryId],
        );
    }

    public static function rankBelowOne(int $entryId, int $rank): self
    {
        return new self(
            "Entry {$entryId} has rank {$rank}, but ranks start at 1.",
            ['rule' => 'invalid_rank', 'entry_id' => $entryId, 'rank' => $rank],
        );
    }

    public static function rankBeyondEntries(int $entryId, int $rank, int $entryCount): self
    {
        return new self(
            "Entry {$entryId} has rank {$rank}, which is beyond the {$entryCount} entries of the event.",
            ['rule' => 'rank_beyond_entries', 'entry_id' => $entryId, 'rank' => $rank, 'entry_count' => $entryCount],
        );
    }

    public static function negativePoints(int $rank, int $tenths): self
    {
        return new self(
            "The points table gives rank {$rank} a negative value.",
            ['rule' => 'negative_points', 'rank' => $rank, 'tenths' => $tenths],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
