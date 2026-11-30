<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

enum DemoOutcome: string
{
    case NotScored = 'not_scored';
    case Scheduled = 'scheduled';
    case Released = 'released';
    case ReleasedLocked = 'released_locked';
    case TieDecided = 'tie_decided';
    case ForfeitConfirmed = 'forfeit_confirmed';
    case RejectedResubmitted = 'rejected_resubmitted';
    case Corrected = 'corrected';
    case ReopenApproved = 'reopen_approved';
    case ReopenDiscarded = 'reopen_discarded';
    case EditedBeforeReview = 'edited_before_review';
    case PhotosWaived = 'photos_waived';
    case Noted = 'noted';
    case JudgedReleased = 'judged_released';
    case JudgedLocked = 'judged_locked';
    case SegmentApproved = 'segment_approved';
    case RoundsApproved = 'rounds_approved';
    case ReleasedToday = 'released_today';
    case AwaitingRelease = 'awaiting_release';
    case UnderReview = 'under_review';
    case Submitted = 'submitted';
    case JudgingInProgress = 'judging_in_progress';

    public function isHistory(): bool
    {
        return in_array($this, [
            self::Released,
            self::ReleasedLocked,
            self::TieDecided,
            self::ForfeitConfirmed,
            self::RejectedResubmitted,
            self::Corrected,
            self::ReopenApproved,
            self::ReopenDiscarded,
            self::EditedBeforeReview,
            self::PhotosWaived,
            self::Noted,
            self::JudgedReleased,
            self::JudgedLocked,
            self::SegmentApproved,
            self::RoundsApproved,
        ], true);
    }

    public function isToday(): bool
    {
        return in_array($this, [
            self::ReleasedToday,
            self::AwaitingRelease,
            self::UnderReview,
            self::Submitted,
            self::JudgingInProgress,
        ], true);
    }
}
