<?php

declare(strict_types=1);

namespace App\Features\Verification\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum LifecycleStage: string implements HasColor, HasIcon, HasLabel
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

    public function getLabel(): string
    {
        return $this->label();
    }

    public function colorName(): string
    {
        return match ($this) {
            self::Scheduled => 'gray',
            self::AwaitingResult, self::Submitted => 'info',
            self::UnderReview => 'warning',
            self::Approved, self::Published => 'success',
            self::Locked => 'primary',
        };
    }

    public function getColor(): string
    {
        return $this->colorName();
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Scheduled => Heroicon::OutlinedCalendarDays,
            self::AwaitingResult => Heroicon::OutlinedClock,
            self::Submitted => Heroicon::OutlinedPaperAirplane,
            self::UnderReview => Heroicon::OutlinedEye,
            self::Approved => Heroicon::OutlinedCheckCircle,
            self::Published => Heroicon::OutlinedMegaphone,
            self::Locked => Heroicon::OutlinedLockClosed,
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
