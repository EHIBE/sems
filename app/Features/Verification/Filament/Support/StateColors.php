<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\LifecycleStage;
use Filament\Support\Icons\Heroicon;

final class StateColors
{
    public static function version(VersionState $state): string
    {
        return $state->getColor();
    }

    public static function stage(LifecycleStage $stage): string
    {
        return $stage->colorName();
    }

    public static function ageBandIcon(string $band): Heroicon
    {
        return match ($band) {
            'danger' => Heroicon::OutlinedExclamationTriangle,
            'warning' => Heroicon::OutlinedClock,
            default => Heroicon::OutlinedCheckCircle,
        };
    }
}
