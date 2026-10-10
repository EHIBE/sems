<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Verification\Enums\VerificationDecision;

final class Labels
{
    public static function entryStatus(EntryStatus $status): string
    {
        return match ($status) {
            EntryStatus::Competing => 'Competing',
            EntryStatus::Forfeit => 'Forfeit',
            EntryStatus::Disqualified => 'Disqualified',
            EntryStatus::NoShow => 'No show',
        };
    }

    public static function decision(VerificationDecision $decision): string
    {
        return match ($decision) {
            VerificationDecision::Opened => 'Opened for review',
            VerificationDecision::ClaimExpired => 'Claim released',
            VerificationDecision::Approved => 'Approved',
            VerificationDecision::CorrectedApproved => 'Corrected and approved',
            VerificationDecision::Rejected => 'Rejected',
            VerificationDecision::Locked => 'Locked',
            VerificationDecision::Reopened => 'Reopened',
            VerificationDecision::ReopenApproved => 'Reopen approved',
            VerificationDecision::ReopenDiscarded => 'Reopen discarded',
            VerificationDecision::Superseded => 'Superseded',
            VerificationDecision::ForfeitConfirmed => 'Forfeit confirmed',
            VerificationDecision::Disqualified => 'Disqualified',
            VerificationDecision::PhotoWaived => 'Photos waived',
            VerificationDecision::Note => 'Note',
        };
    }

    public static function decisionColor(VerificationDecision $decision): string
    {
        return match ($decision) {
            VerificationDecision::Approved, VerificationDecision::CorrectedApproved, VerificationDecision::ReopenApproved, VerificationDecision::Locked => 'success',
            VerificationDecision::Rejected, VerificationDecision::Disqualified => 'danger',
            VerificationDecision::Opened, VerificationDecision::Reopened, VerificationDecision::PhotoWaived, VerificationDecision::ForfeitConfirmed => 'warning',
            VerificationDecision::ClaimExpired, VerificationDecision::ReopenDiscarded, VerificationDecision::Superseded => 'gray',
            VerificationDecision::Note => 'info',
        };
    }
}
