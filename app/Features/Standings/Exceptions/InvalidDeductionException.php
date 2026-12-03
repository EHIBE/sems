<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Features\Standings\Support\PointsText;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidDeductionException extends ProblemException
{
    public static function reasonTooShort(int $minimum): self
    {
        return new self("The reason must have at least {$minimum} characters.", ['rule' => 'reason_too_short', 'minimum' => $minimum]);
    }

    public static function reasonTooLong(int $maximum): self
    {
        return new self("The reason may have at most {$maximum} characters.", ['rule' => 'reason_too_long', 'maximum' => $maximum]);
    }

    public static function noteTooShort(int $minimum): self
    {
        return new self("The finalize note must have at least {$minimum} characters.", ['rule' => 'note_too_short', 'minimum' => $minimum]);
    }

    public static function amountNotPositive(): self
    {
        return new self('A deduction must be more than 0 points.', ['rule' => 'amount_not_positive']);
    }

    public static function teamNotRanked(int $eventId, int $teamId): self
    {
        return new self('That team has no place in the official result of that event.', ['rule' => 'team_not_ranked', 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public static function teamNotInCategory(int $categoryId, int $teamId): self
    {
        return new self('That team has no official points in that category.', ['rule' => 'team_not_in_category', 'category_id' => $categoryId, 'team_id' => $teamId]);
    }

    public static function exceedsCategoryPoints(string $categoryName, string $teamCode, int $categoryTenths, int $availableTenths): self
    {
        return new self(
            $categoryName.' deductions for '.$teamCode.' would exceed its '.PointsText::fromTenths($categoryTenths).' category points. At most '.PointsText::fromTenths($availableTenths).' more points can be deducted.',
            ['rule' => 'exceeds_category_points', 'category_tenths' => $categoryTenths, 'available_tenths' => $availableTenths],
        );
    }

    public static function exceedsPoints(int $availableTenths): self
    {
        return new self(
            'The deductions would exceed the official points of the team in this event. At most '.PointsText::fromTenths($availableTenths).' more points can be deducted.',
            ['rule' => 'exceeds_points', 'available_tenths' => $availableTenths],
        );
    }

    public static function notFound(int $deductionId): self
    {
        return new self('That deduction is not an active deduction of this deliberation.', ['rule' => 'not_found', 'deduction_id' => $deductionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
