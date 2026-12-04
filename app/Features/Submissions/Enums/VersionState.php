<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum VersionState: string implements HasColor, HasIcon, HasLabel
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

    /**
     * @return list<self> The states SSG may read (D216)
     */
    public static function official(): array
    {
        return [self::Approved, self::Locked];
    }

    /**
     * @return list<string>
     */
    public static function officialValues(): array
    {
        return array_map(static fn (self $state): string => $state->value, self::official());
    }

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

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::UnderReview, self::Reopened => 'warning',
            self::Rejected => 'danger',
            self::Approved, self::Locked => 'success',
            self::Draft, self::Superseded, self::Discarded => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Draft => Heroicon::OutlinedPencilSquare,
            self::Submitted => Heroicon::OutlinedPaperAirplane,
            self::UnderReview => Heroicon::OutlinedMagnifyingGlass,
            self::Rejected => Heroicon::OutlinedXCircle,
            self::Approved => Heroicon::OutlinedCheckCircle,
            self::Locked => Heroicon::OutlinedLockClosed,
            self::Reopened => Heroicon::OutlinedLockOpen,
            self::Superseded => Heroicon::OutlinedArchiveBox,
            self::Discarded => Heroicon::OutlinedTrash,
        };
    }
}
