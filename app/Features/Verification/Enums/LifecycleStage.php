<?php

declare(strict_types=1);

namespace App\Features\Verification\Enums;

enum LifecycleStage: string
{
    case Scheduled = 'scheduled';
    case AwaitingResult = 'awaiting_result';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Published = 'published';
    case Locked = 'locked';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::AwaitingResult => 'Awaiting result',
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under review',
            self::Approved => 'Approved',
            self::Published => 'Published',
            self::Locked => 'Locked',
        };
    }

    public function canLock(): bool
    {
        return $this === self::Approved || $this === self::Published;
    }

    public function canReopen(): bool
    {
        return in_array($this, [self::Approved, self::Published, self::Locked], true);
    }
}
