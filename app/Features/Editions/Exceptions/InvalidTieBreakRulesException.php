<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Features\Editions\Enums\TieRuleType;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\QueryException;

final class InvalidTieBreakRulesException extends ProblemException
{
    public static function totalPointsNotFirst(): self
    {
        return new self('The first tie-break rule must be total points.', ['rule' => 'total_points']);
    }

    public static function totalPointsRepeated(int $position): self
    {
        return new self("Total points can only be the first tie-break rule, not rule {$position}.", ['position' => $position]);
    }

    public static function missingType(int $position): self
    {
        return new self("Rule {$position} needs a type.", ['position' => $position]);
    }

    public static function tooMany(int $limit): self
    {
        return new self("A tie-break list may hold at most {$limit} rules.", ['limit' => $limit]);
    }

    public static function positionsNotContiguous(): self
    {
        return new self('Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.');
    }

    public static function parameterMismatch(int $position, TieRuleType $type): self
    {
        $needs = match (true) {
            $type->needsEvent() => 'an event and no category',
            $type->needsCategory() => 'a category and no event',
            default => 'no event and no category',
        };

        return new self(
            "Rule {$position} ({$type->value}) takes {$needs}.",
            ['position' => $position, 'rule' => $type->value],
        );
    }

    public static function duplicate(int $position, TieRuleType $type): self
    {
        return new self(
            "Rule {$position} repeats an earlier {$type->value} rule.",
            ['position' => $position, 'rule' => $type->value],
        );
    }

    public static function manualNotLast(int $position): self
    {
        return new self("The manual decision rule must be last, not rule {$position}.", ['position' => $position]);
    }

    public static function unknownEvent(int $position, int $eventId): self
    {
        return new self(
            "Rule {$position} names an event that is not part of this edition.",
            ['position' => $position, 'event_id' => $eventId],
        );
    }

    public static function unknownCategory(int $position, int $categoryId): self
    {
        return new self(
            "Rule {$position} names a category that does not exist.",
            ['position' => $position, 'category_id' => $categoryId],
        );
    }

    public static function staleParameter(QueryException $previous): self
    {
        return new self(
            'An event or category in the list was removed while saving. Reload the page and try again.',
            [],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
