<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidStandingsInputException extends ProblemException
{
    public static function duplicateDepartment(int $departmentId): self
    {
        return new self(
            "Department {$departmentId} appears more than once in the standings input.",
            ['rule' => 'duplicate_department', 'department_id' => $departmentId],
        );
    }

    public static function categoryWithoutWeight(int $eventId, int $categoryId): self
    {
        return new self(
            "Event {$eventId} belongs to category {$categoryId}, which has no weight in the percentage-based overall scoring.",
            ['rule' => 'category_without_weight', 'event_id' => $eventId, 'category_id' => $categoryId],
        );
    }

    public static function duplicateEvent(int $eventId): self
    {
        return new self(
            "Event {$eventId} appears more than once in the standings input.",
            ['rule' => 'duplicate_event', 'event_id' => $eventId],
        );
    }

    public static function unknownEntry(int $eventId, int $entryId): self
    {
        return new self(
            "Entry {$entryId} of event {$eventId} belongs to no department of the standings input.",
            ['rule' => 'unknown_entry', 'event_id' => $eventId, 'entry_id' => $entryId],
        );
    }

    public static function unknownDepartment(int $eventId, int $departmentId): self
    {
        return new self(
            "Department {$departmentId} of event {$eventId} is not in the standings input.",
            ['rule' => 'unknown_department', 'event_id' => $eventId, 'department_id' => $departmentId],
        );
    }

    public static function ruleNeedsEvent(int $position): self
    {
        return new self(
            "Tie-break rule {$position} needs an event.",
            ['rule' => 'rule_needs_event', 'position' => $position],
        );
    }

    public static function ruleNeedsCategory(int $position): self
    {
        return new self(
            "Tie-break rule {$position} needs a category.",
            ['rule' => 'rule_needs_category', 'position' => $position],
        );
    }

    public static function invalidDecision(int $decisionId): self
    {
        return new self(
            "Tie decision {$decisionId} does not order exactly the departments it names.",
            ['rule' => 'invalid_decision', 'decision_id' => $decisionId],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ServerError;
    }
}
