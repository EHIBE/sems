<?php

declare(strict_types=1);

namespace App\Shared\Audit;

enum AuditAction: string
{
    case ResultSubmitted = 'result.submitted';
    case ResultOpened = 'result.opened';
    case ResultClaimExpired = 'result.claim_expired';
    case ResultApproved = 'result.approved';
    case ResultCorrected = 'result.corrected';
    case ResultRejected = 'result.rejected';
    case ResultLocked = 'result.locked';
    case ResultReopened = 'result.reopened';
    case ResultReopenApproved = 'result.reopen_approved';
    case ResultReopenDiscarded = 'result.reopen_discarded';
    case ResultSuperseded = 'result.superseded';
    case ResultNoteAdded = 'result.note_added';
    case ResultPhotoWaived = 'result.photo_waived';
    case ResultPhotoAttached = 'result.photo_attached';
    case ResultPublished = 'result.published';
    case ResultReleaseScheduled = 'result.release_scheduled';
    case ForfeitReported = 'forfeit.reported';
    case ForfeitConfirmed = 'forfeit.confirmed';
    case ForfeitDismissed = 'forfeit.dismissed';
    case ForfeitPhotoAttached = 'forfeit.photo_attached';
    case EntryDisqualified = 'entry.disqualified';
    case JudgeLocked = 'judge.locked';
    case JudgeUnlocked = 'judge.unlocked';
    case JudgeAssigned = 'judge.assigned';
    case JudgeAssignmentRemoved = 'judge.assignment_removed';
    case JudgeScoresEnteredByTabulator = 'judge.scores_entered_by_coa';
    case JudgePinReset = 'judge.pin_reset';
    case JudgeLockout = 'judge.lockout';
    case JudgeUnlockRequested = 'judge.unlock_requested';
    case JudgeUnlockRequestAnswered = 'judge.unlock_request_answered';
    case JudgingSetupUpdated = 'judging.setup_updated';
    case AuthLoginFailed = 'auth.login_failed';
    case AuthLockout = 'auth.lockout';
    case AuthDenied = 'auth.denied';
    case AccountCreated = 'account.created';
    case AccountUpdated = 'account.updated';
    case AccountDeactivated = 'account.deactivated';
    case AccountPasswordReset = 'account.password_reset';
    case AccountImpersonationStarted = 'account.impersonation_started';
    case AccountImpersonationEnded = 'account.impersonation_ended';
    case EventCreated = 'event.created';
    case EventUpdated = 'event.updated';
    case EventRescheduled = 'event.rescheduled';
    case PointsTableUpdated = 'points_table.updated';
    case RoundUpdated = 'round.updated';
    case SettingsUpdated = 'settings.updated';
    case EditionUpdated = 'edition.updated';
    case DirectoryUpdated = 'directory.updated';
    case StandingsRecomputed = 'standings.recomputed';
    case StandingsHidden = 'standings.hidden';
    case StandingsCurtainUpdated = 'standings.curtain_updated';
    case StandingsRevealed = 'standings.revealed';
    case SlideshowUpdated = 'slideshow.updated';
    case TieDecided = 'tie.decided';
    case DeliberationStarted = 'deliberation.started';
    case DeliberationFinalized = 'deliberation.finalized';
    case DeductionRecorded = 'deduction.recorded';
    case DeductionRemoved = 'deduction.removed';
    case AdditionRecorded = 'addition.recorded';
    case AdditionRemoved = 'addition.removed';
    case ReleaseRun = 'release.run';
    case RehearsalReset = 'rehearsal.reset';
    case DemoPurged = 'demo.purged';
    case BackupTriggered = 'backup.triggered';
    case JobRetried = 'job.retried';
    case ReportExported = 'report.exported';
    case ReportThrottled = 'report.throttled';
}
