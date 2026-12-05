<?php

declare(strict_types=1);

namespace App\Features\Notifications\Enums;

enum NotificationType: string
{
    case ResultSubmitted = 'result.submitted';
    case ResultUnderReview = 'result.under_review';
    case ResultApproved = 'result.approved';
    case ResultCorrected = 'result.corrected';
    case ResultRejected = 'result.rejected';
    case ResultReopened = 'result.reopened';
    case ResultLocked = 'result.locked';
    case ResultLateEvidence = 'result.late_evidence';
    case ForfeitReported = 'forfeit.reported';
    case DeductionReported = 'deduction.reported';
    case JudgeRoundLocked = 'judging.round_locked';
    case RoundTabulated = 'judging.round_tabulated';
    case TabulationBlocked = 'judging.tabulation_blocked';
    case JudgeUnlocked = 'judging.unlocked';
    case ScheduleChanged = 'schedule.changed';
    case ReleaseCompleted = 'release.completed';
    case QueueAgeExceeded = 'verification.queue_age_exceeded';
    case HealthAlert = 'health.alert';
    case VolunteerAssigned = 'volunteer.assigned';
    case VolunteerUnassigned = 'volunteer.unassigned';
    case HelpTicketOpened = 'help_ticket.opened';
    case HelpTicketAnswered = 'help_ticket.answered';

    public function isResult(): bool
    {
        return str_starts_with($this->value, 'result.');
    }

    public function reachesOrganizer(): bool
    {
        return ! in_array($this, [
            self::ResultSubmitted,
            self::ResultUnderReview,
            self::ResultRejected,
            self::ResultReopened,
            self::ResultLateEvidence,
            self::ForfeitReported,
            self::RoundTabulated,
            self::QueueAgeExceeded,
        ], true);
    }

    public function carriesResult(): bool
    {
        return in_array($this, [self::ResultSubmitted, self::ResultApproved, self::ResultCorrected], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::ResultSubmitted => 'Result submitted',
            self::ResultUnderReview => 'Result under review',
            self::ResultApproved => 'Result verified',
            self::ResultCorrected => 'Result corrected',
            self::ResultRejected => 'Result rejected',
            self::ResultReopened => 'Result reopened',
            self::ResultLocked => 'Result locked',
            self::ResultLateEvidence => 'Late evidence attached',
            self::ForfeitReported => 'Forfeit reported',
            self::DeductionReported => 'Deduction reported',
            self::JudgeRoundLocked => 'Judge locked a round',
            self::RoundTabulated => 'Round tabulated',
            self::TabulationBlocked => 'Tabulation blocked',
            self::JudgeUnlocked => 'Judge unlocked',
            self::ScheduleChanged => 'Schedule changed',
            self::ReleaseCompleted => 'Public release done',
            self::QueueAgeExceeded => 'Queue age over threshold',
            self::HealthAlert => 'System alert',
            self::VolunteerAssigned => 'Assignment added',
            self::VolunteerUnassigned => 'Assignment removed',
            self::HelpTicketOpened => 'Help ticket opened',
            self::HelpTicketAnswered => 'Help ticket answered',
        };
    }

    public function status(): string
    {
        return match ($this) {
            self::ResultSubmitted => 'Submitted',
            self::ResultUnderReview => 'Under review',
            self::ResultApproved, self::ResultLocked => 'Verified',
            self::ResultCorrected => 'Corrected',
            self::ResultRejected => 'Rejected',
            self::ResultReopened => 'Reopened',
            self::ResultLateEvidence => 'Late evidence',
            self::ForfeitReported => 'Forfeit reported',
            self::DeductionReported => 'Awaiting review',
            self::JudgeRoundLocked => 'Locked',
            self::RoundTabulated => 'Tabulated',
            self::TabulationBlocked => 'Blocked',
            self::JudgeUnlocked => 'Unlocked',
            self::ScheduleChanged => 'Rescheduled',
            self::ReleaseCompleted => 'Released',
            self::QueueAgeExceeded => 'Overdue',
            self::HealthAlert => 'Alert',
            self::VolunteerAssigned => 'Assigned',
            self::VolunteerUnassigned => 'Unassigned',
            self::HelpTicketOpened => 'Awaiting reply',
            self::HelpTicketAnswered => 'Answered',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ResultApproved, self::ResultLocked, self::RoundTabulated, self::ReleaseCompleted => 'success',
            self::ResultCorrected, self::ResultReopened, self::ForfeitReported, self::DeductionReported, self::JudgeUnlocked, self::ScheduleChanged, self::QueueAgeExceeded, self::HealthAlert, self::VolunteerUnassigned => 'warning',
            self::VolunteerAssigned, self::HelpTicketOpened, self::HelpTicketAnswered => 'info',
            self::ResultRejected, self::TabulationBlocked => 'danger',
            self::ResultSubmitted, self::ResultUnderReview, self::ResultLateEvidence, self::JudgeRoundLocked => 'info',
        };
    }
}
