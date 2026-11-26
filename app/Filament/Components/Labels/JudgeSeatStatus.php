<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Judging\Actions\LoginJudgeAction;
use App\Features\Judging\Support\DisplayTime;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;

enum JudgeSeatStatus: string
{
    case Removed = 'removed';
    case LockedOut = 'locked_out';
    case FailedAttempts = 'failed_attempts';
    case Active = 'active';

    public static function of(bool $isActive, int $failedAttempts, ?CarbonImmutable $lockedUntil, CarbonImmutable $now): self
    {
        return match (true) {
            ! $isActive => self::Removed,
            $lockedUntil instanceof CarbonImmutable && $lockedUntil->greaterThan($now) => self::LockedOut,
            ! $lockedUntil instanceof CarbonImmutable && $failedAttempts > 0 => self::FailedAttempts,
            default => self::Active,
        };
    }

    public static function label(bool $isActive, int $failedAttempts, ?CarbonImmutable $lockedUntil, CarbonImmutable $now): string
    {
        return match (self::of($isActive, $failedAttempts, $lockedUntil, $now)) {
            self::Removed => 'Removed',
            self::LockedOut => self::lockedOutLabel($lockedUntil ?? $now, $now),
            self::FailedAttempts => 'Failed attempts '.$failedAttempts.' of '.LoginJudgeAction::MAX_FAILURES,
            self::Active => 'Active',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Removed => 'gray',
            self::LockedOut => 'danger',
            self::FailedAttempts => 'warning',
            self::Active => 'success',
        };
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Removed => Heroicon::OutlinedUserMinus,
            self::LockedOut => Heroicon::OutlinedLockClosed,
            self::FailedAttempts => Heroicon::OutlinedExclamationTriangle,
            self::Active => Heroicon::OutlinedCheckCircle,
        };
    }

    private static function lockedOutLabel(CarbonImmutable $lockedUntil, CarbonImmutable $now): string
    {
        $minutesLeft = (int) ceil(($lockedUntil->getTimestamp() - $now->getTimestamp()) / 60);

        return 'Locked out until '.$lockedUntil->setTimezone(DisplayTime::timezone())->format('H:i').' ('.$minutesLeft.' min left)';
    }
}
