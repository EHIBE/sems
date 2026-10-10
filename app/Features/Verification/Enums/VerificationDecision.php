<?php

declare(strict_types=1);

namespace App\Features\Verification\Enums;

enum VerificationDecision: string
{
    case Opened = 'opened';
    case ClaimExpired = 'claim_expired';
    case Approved = 'approved';
    case CorrectedApproved = 'corrected_approved';
    case Rejected = 'rejected';
    case Locked = 'locked';
    case Reopened = 'reopened';
    case ReopenApproved = 'reopen_approved';
    case ReopenDiscarded = 'reopen_discarded';
    case Superseded = 'superseded';
    case ForfeitConfirmed = 'forfeit_confirmed';
    case Disqualified = 'disqualified';
    case PhotoWaived = 'photo_waived';
    case Note = 'note';
}
