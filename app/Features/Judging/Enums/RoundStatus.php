<?php

declare(strict_types=1);

namespace App\Features\Judging\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum RoundStatus: string implements HasColor, HasIcon, HasLabel
{
    case SetupIncomplete = 'setup_incomplete';
    case NoJudges = 'no_judges';
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case AllLockedWaitingForMethod = 'all_locked_waiting_for_method';
    case AllLockedNotTabulated = 'all_locked_not_tabulated';
    case Tabulated = 'tabulated';

    public function getLabel(): string
    {
        return match ($this) {
            self::SetupIncomplete => 'Setup incomplete',
            self::NoJudges => 'No judges assigned',
            self::NotStarted => 'Not started',
            self::InProgress => 'In progress',
            self::AllLockedWaitingForMethod => 'All locked, waiting for a method',
            self::AllLockedNotTabulated => 'All locked, not tabulated',
            self::Tabulated => 'Tabulated',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SetupIncomplete, self::NoJudges, self::AllLockedWaitingForMethod => 'danger',
            self::NotStarted => 'gray',
            self::InProgress => 'info',
            self::AllLockedNotTabulated => 'warning',
            self::Tabulated => 'success',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::SetupIncomplete => Heroicon::OutlinedExclamationTriangle,
            self::NoJudges => Heroicon::OutlinedUserMinus,
            self::NotStarted => Heroicon::OutlinedClock,
            self::InProgress => Heroicon::OutlinedPencilSquare,
            self::AllLockedWaitingForMethod => Heroicon::OutlinedAdjustmentsHorizontal,
            self::AllLockedNotTabulated => Heroicon::OutlinedLockClosed,
            self::Tabulated => Heroicon::OutlinedCheckCircle,
        };
    }
}
