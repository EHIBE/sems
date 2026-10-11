<?php

declare(strict_types=1);

namespace App\Features\Verification\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum VerificationDecision: string implements HasColor, HasIcon, HasLabel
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

    public function getLabel(): string
    {
        return match ($this) {
            self::Opened => 'Opened for review',
            self::ClaimExpired => 'Claim released',
            self::Approved => 'Approved',
            self::CorrectedApproved => 'Corrected and approved',
            self::Rejected => 'Rejected',
            self::Locked => 'Locked',
            self::Reopened => 'Reopened',
            self::ReopenApproved => 'Reopen approved',
            self::ReopenDiscarded => 'Reopen discarded',
            self::Superseded => 'Superseded',
            self::ForfeitConfirmed => 'Forfeit confirmed',
            self::Disqualified => 'Disqualified',
            self::PhotoWaived => 'Photos waived',
            self::Note => 'Note',
        };
    }

    public function colorName(): string
    {
        return match ($this) {
            self::Approved, self::CorrectedApproved, self::ReopenApproved, self::Locked => 'success',
            self::Rejected, self::Disqualified => 'danger',
            self::Opened, self::Reopened, self::PhotoWaived, self::ForfeitConfirmed => 'warning',
            self::ClaimExpired, self::ReopenDiscarded, self::Superseded => 'gray',
            self::Note => 'info',
        };
    }

    public function isApproval(): bool
    {
        return in_array($this, [self::Approved, self::CorrectedApproved, self::ReopenApproved], true);
    }

    public function getColor(): string
    {
        return $this->colorName();
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Opened => Heroicon::OutlinedPlay,
            self::ClaimExpired => Heroicon::OutlinedClock,
            self::Approved, self::ReopenApproved => Heroicon::OutlinedCheckCircle,
            self::CorrectedApproved => Heroicon::OutlinedPencilSquare,
            self::Rejected => Heroicon::OutlinedXCircle,
            self::Locked => Heroicon::OutlinedLockClosed,
            self::Reopened => Heroicon::OutlinedLockOpen,
            self::ReopenDiscarded => Heroicon::OutlinedTrash,
            self::Superseded => Heroicon::OutlinedArrowPath,
            self::ForfeitConfirmed => Heroicon::OutlinedFlag,
            self::Disqualified => Heroicon::OutlinedNoSymbol,
            self::PhotoWaived => Heroicon::OutlinedPhoto,
            self::Note => Heroicon::OutlinedChatBubbleLeftEllipsis,
        };
    }
}
