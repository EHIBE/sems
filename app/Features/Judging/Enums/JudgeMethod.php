<?php

declare(strict_types=1);

namespace App\Features\Judging\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum JudgeMethod: string implements HasColor, HasIcon, HasLabel
{
    case Average = 'average';
    case TrimmedMean = 'trimmed_mean';
    case RankSum = 'rank_sum';
    case Unset = 'unset';

    public function isImplemented(): bool
    {
        return $this === self::Average || $this === self::RankSum;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Average => 'Average',
            self::TrimmedMean => 'Trimmed mean',
            self::RankSum => 'Rank sum',
            self::Unset => 'Not set',
        };
    }

    public function getColor(): string
    {
        return match (true) {
            $this === self::Unset => 'warning',
            $this->isImplemented() => 'success',
            default => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Average => Heroicon::OutlinedCalculator,
            self::TrimmedMean => Heroicon::OutlinedAdjustmentsHorizontal,
            self::RankSum => Heroicon::OutlinedHashtag,
            self::Unset => Heroicon::OutlinedExclamationTriangle,
        };
    }
}
