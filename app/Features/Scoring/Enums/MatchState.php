<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum MatchState: string implements HasColor, HasIcon, HasLabel
{
    case Waiting = 'waiting';
    case Ready = 'ready';
    case AwaitingApproval = 'awaiting_approval';
    case Decided = 'decided';
    case Drawn = 'drawn';
    case WhatIf = 'what_if';
    case NotNeeded = 'not_needed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting for teams',
            self::Ready => 'Next to play',
            self::AwaitingApproval => 'Result awaiting approval',
            self::Decided => 'Decided',
            self::Drawn => 'Draw',
            self::WhatIf => 'What if, not saved',
            self::NotNeeded => 'Not needed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Waiting, self::NotNeeded => 'gray',
            self::Ready => 'info',
            self::AwaitingApproval => 'warning',
            self::Decided, self::Drawn => 'success',
            self::WhatIf => 'primary',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Waiting => Heroicon::OutlinedClock,
            self::Ready => Heroicon::OutlinedPlay,
            self::AwaitingApproval => Heroicon::OutlinedEye,
            self::Decided => Heroicon::OutlinedCheckCircle,
            self::Drawn => Heroicon::OutlinedScale,
            self::WhatIf => Heroicon::OutlinedSparkles,
            self::NotNeeded => Heroicon::OutlinedMinusCircle,
        };
    }

    public function isSettled(): bool
    {
        return in_array($this, [self::Decided, self::Drawn, self::WhatIf, self::NotNeeded], true);
    }
}
