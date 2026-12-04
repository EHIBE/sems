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
        return new self('Deductions can be reported only for a scored event of the current edition or one of its pageant segments.', ['rule' => 'event_not_reportable', 'event_id' => $eventId]);
    }

    public static function teamNotEntered(int $eventId, int $teamId): self
    {
        return new self('That team has no entry in that event.', ['rule' => 'team_not_entered', 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public static function teamHasSeveralCandidates(int $eventId, int $teamId): self
    {
        return new self('That team has more than one candidate in that segment, so a segment deduction cannot tell them apart.', ['rule' => 'team_has_several_candidates', 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public static function percentOutOfRange(): self
    {
        return new self('A percent deduction must be from 0.01 to 100 percent of the segment score.', ['rule' => 'percent_out_of_range']);
    }

    public static function kindNeedsSegment(): self
    {
        return new self('Points per judge and percent deductions apply only to a pageant segment. Use fixed points for an event.', ['rule' => 'kind_needs_segment']);
    }

    public static function perJudgeNeedsJudges(): self
    {
        return new self('Points per judge apply only to a judged segment. Use fixed points for a segment COA scores.', ['rule' => 'per_judge_needs_judges']);
    }

    public static function roundNotInEvent(int $roundId): self
    {
        return new self('That round is not a round of that event.', ['rule' => 'round_not_in_event', 'round_id' => $roundId]);
    }

    public static function oneTarget(): self
    {
        return new self('A deduction report takes points from one event or from one category total, not both.', ['rule' => 'one_target']);
    }

    public static function categoryNeedsFixed(): self
    {
        return new self('A deduction from a category total must be fixed points.', ['rule' => 'category_needs_fixed']);
    }

    public static function categoryNotReportable(int $categoryId): self
    {
        return new self('Deductions from a category total can be reported only for a category with a scored event in the current edition.', ['rule' => 'category_not_reportable', 'category_id' => $categoryId]);
    }

    public static function teamNotInCategory(int $categoryId, int $teamId): self
    {
        return new self('That team has no entry in any scored event of that category.', ['rule' => 'team_not_in_category', 'category_id' => $categoryId, 'team_id' => $teamId]);
    }

    public static function additionTarget(): self
    {
        return new self('An addition report adds fixed points to one team, in one event or in the team total. It takes no round, no category and no segment.', ['rule' => 'addition_target']);
    }

    public static function additionEventNotReportable(int $eventId): self
    {
        return new self('Additions can be reported only for a scored event of the current edition.', ['rule' => 'addition_event_not_reportable', 'event_id' => $eventId]);
    }

    public static function directionLocked(): self
    {
        return new self('A report cannot change from a deduction to an addition or back. File a new report.', ['rule' => 'direction_locked']);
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
