<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\SideLabels;

final readonly class MatchSettingsData
{
    public const int MAX_PERIODS = 9;

    public const int MAX_LABEL_LENGTH = 20;

    public const int MAX_PERIOD_SCORE = 999;

    public function __construct(
        public bool $hasGrandFinalReset = true,
        public int $periodCount = 0,
        public int $finalPeriodCount = 0,
        public ?string $periodLabel = null,
        public ?string $extraPeriodLabel = null,
        public PeriodWinnerRule $periodWinnerRule = PeriodWinnerRule::MostPeriodsWon,
        public SideLabels $sideLabels = SideLabels::HomeAndAway,
    ) {}

    public function hasPeriods(): bool
    {
        return $this->periodCount > 0;
    }

    public function hasExtraPeriod(): bool
    {
        return $this->hasPeriods() && $this->extraPeriodLabel !== null;
    }

    public function periodCountFor(bool $isDecidingMatch): int
    {
        return $isDecidingMatch ? $this->finalPeriodCount : $this->periodCount;
    }

    public function periodName(int $period, bool $isDecidingMatch): string
    {
        if ($period > $this->periodCountFor($isDecidingMatch) && $this->extraPeriodLabel !== null) {
            return $this->extraPeriodLabel;
        }

        return ($this->periodLabel ?? 'Period').' '.$period;
    }
}
