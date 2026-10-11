<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\VersionState;

enum SummaryTag: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Verified = 'verified';
    case Corrected = 'corrected';
    case Rejected = 'rejected';

    public static function of(VersionState $state, bool $corrected): ?self
    {
        return match ($state) {
            VersionState::Submitted => self::Submitted,
            VersionState::UnderReview => self::UnderReview,
            VersionState::Approved, VersionState::Locked => $corrected ? self::Corrected : self::Verified,
            VersionState::Rejected => self::Rejected,
            VersionState::Draft, VersionState::Reopened, VersionState::Superseded, VersionState::Discarded => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'SUBMITTED',
            self::UnderReview => 'UNDER REVIEW',
            self::Verified => 'VERIFIED',
            self::Corrected => 'CORRECTED',
            self::Rejected => 'REJECTED',
        };
    }

    public function isUnverified(): bool
    {
        return $this === self::Submitted || $this === self::UnderReview;
    }
}
