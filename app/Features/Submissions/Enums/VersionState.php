<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum VersionState: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Rejected = 'rejected';
    case Approved = 'approved';
    case Locked = 'locked';
    case Reopened = 'reopened';
    case Superseded = 'superseded';
    case Discarded = 'discarded';

    public function isOfficial(): bool
    {
        return $this === self::Approved || $this === self::Locked;
    }

    public function isAwaitingReview(): bool
    {
        return $this === self::Submitted || $this === self::UnderReview;
    }

    public function isHistory(): bool
    {
        return $this === self::Superseded || $this === self::Discarded;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under review',
            self::Rejected => 'Rejected',
            self::Approved => 'Approved',
            self::Locked => 'Locked',
            self::Reopened => 'Reopened',
            self::Superseded => 'Superseded',
            self::Discarded => 'Discarded',
        };
    }
}
