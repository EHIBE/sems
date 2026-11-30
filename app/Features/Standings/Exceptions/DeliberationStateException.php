<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class DeliberationStateException extends ProblemException
{
    public static function editionNotActive(int $editionId): self
    {
        return new self('The final deliberation runs only in an active edition.', ['rule' => 'edition_not_active', 'edition_id' => $editionId]);
    }

    public static function noScoredEvents(int $editionId): self
    {
        return new self('The edition has no scored event to deliberate on.', ['rule' => 'no_scored_events', 'edition_id' => $editionId]);
    }

    public static function eventNotLocked(int $eventId, string $eventName): self
    {
        return new self("{$eventName} is not locked. Lock every scored event first.", ['rule' => 'event_not_locked', 'event_id' => $eventId]);
    }

    public static function alreadyStarted(int $editionId): self
    {
        return new self('The final deliberation of this edition has already started.', ['rule' => 'already_started', 'edition_id' => $editionId]);
    }

    public static function notStarted(int $editionId): self
    {
        return new self('The final deliberation of this edition has not started.', ['rule' => 'not_started', 'edition_id' => $editionId]);
    }

    public static function finalized(int $editionId): self
    {
        return new self('The final deliberation is finalized. Its deductions can no longer change.', ['rule' => 'finalized', 'edition_id' => $editionId]);
    }

    public static function additionsFinalized(int $editionId): self
    {
        return new self('The final deliberation is finalized. Its additions can no longer change.', ['rule' => 'finalized', 'edition_id' => $editionId]);
    }

    public static function awardLocked(string $title): self
    {
        return new self("{$title} has a winner, or its final deliberation is finalized or its edition closed, so it can no longer change.", ['rule' => 'award_locked']);
    }

    public static function awardsFinalized(int $editionId): self
    {
        return new self('The final deliberation is finalized. Its awards can no longer change.', ['rule' => 'finalized', 'edition_id' => $editionId]);
    }

    public static function awardWinnersClosed(int $editionId): self
    {
        return new self('Award winners are assigned or removed only while the final deliberation is in progress.', ['rule' => 'award_winners_closed', 'edition_id' => $editionId]);
    }

    /**
     * @param  list<string>  $breaches
     */
    public static function deductionsExceedPoints(array $breaches): self
    {
        return new self('Deductions exceed the official points of: '.implode('; ', $breaches).'.', ['rule' => 'deductions_exceed_points', 'breaches' => $breaches]);
    }

    /**
     * @param  list<string>  $reports
     */
    public static function pendingDeductionReports(array $reports): self
    {
        return new self('Approve or reject every deduction report first. Still pending: '.implode('; ', $reports).'.', ['rule' => 'pending_deduction_reports', 'reports' => $reports]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
