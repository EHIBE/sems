<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Features\Standings\Support\PointsText;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidDeductionReportException extends ProblemException
{
    public static function amountNotPositive(): self
    {
        return new self('A deduction report must be for more than 0 points.', ['rule' => 'amount_not_positive']);
    }

    public static function amountTooLarge(int $maximumTenths): self
    {
        return new self('A deduction report may be for at most '.PointsText::fromTenths($maximumTenths).' points.', ['rule' => 'amount_too_large', 'maximum_tenths' => $maximumTenths]);
    }

    public static function textLength(string $field, int $minimum, int $maximum): self
    {
        return new self("The {$field} must have from {$minimum} to {$maximum} characters.", ['rule' => 'text_length', 'field' => $field, 'minimum' => $minimum, 'maximum' => $maximum]);
    }

    public static function notPlainText(string $field): self
    {
        return new self("The {$field} must be plain text without hidden control characters.", ['rule' => 'not_plain_text', 'field' => $field]);
    }

    public static function photoCount(int $minimum, int $maximum): self
    {
        return new self("Attach from {$minimum} to {$maximum} evidence photos.", ['rule' => 'photo_count', 'minimum' => $minimum, 'maximum' => $maximum]);
    }

    public static function inTheFuture(): self
    {
        return new self('The time of the infraction cannot be in the future.', ['rule' => 'in_the_future']);
    }

    public static function eventNotReportable(int $eventId): self
    {
        return new self('Deductions can be reported only for a scored event of the current edition, not for a segment.', ['rule' => 'event_not_reportable', 'event_id' => $eventId]);
    }

    public static function teamNotEntered(int $eventId, int $teamId): self
    {
        return new self('That team has no entry in that event.', ['rule' => 'team_not_entered', 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public static function roundNotInEvent(int $roundId): self
    {
        return new self('That round is not a round of that event.', ['rule' => 'round_not_in_event', 'round_id' => $roundId]);
    }

    public static function notFound(int $reportId): self
    {
        return new self('That deduction report was not found.', ['rule' => 'not_found', 'deduction_report_id' => $reportId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
