<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\LifecycleStage;

final class StateColors
{
    public static function version(VersionState $state): string
    {
        return match ($state) {
            VersionState::Submitted => 'info',
            VersionState::UnderReview, VersionState::Reopened => 'warning',
            VersionState::Rejected => 'danger',
            VersionState::Approved, VersionState::Locked => 'success',
            VersionState::Draft, VersionState::Superseded, VersionState::Discarded => 'gray',
        };
    }

    public static function stage(LifecycleStage $stage): string
    {
        return match ($stage) {
            LifecycleStage::Scheduled => 'gray',
            LifecycleStage::AwaitingResult => 'info',
            LifecycleStage::Submitted => 'info',
            LifecycleStage::UnderReview => 'warning',
            LifecycleStage::Approved => 'success',
            LifecycleStage::Published => 'success',
            LifecycleStage::Locked => 'primary',
        };
    }
}
