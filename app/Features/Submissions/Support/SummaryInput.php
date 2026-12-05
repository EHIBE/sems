<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Events\Enums\SideLabels;
use Carbon\CarbonImmutable;

final readonly class SummaryInput
{
    /**
     * @param  array<int, SummaryLine>  $lines
     * @param  string|null  $periodLabel  The name of one period, such as "Quarter" or "Set"
     * @param  int  $regularPeriods  The periods before overtime; 0 when the event has no overtime
     */
    public function __construct(
        public string $eventName,
        public string $categoryName,
        public ?string $scopeLabel,
        public SummaryTag $tag,
        public array $lines,
        public ?CarbonImmutable $at,
        public ?CarbonImmutable $releaseAt,
        public bool $withheld = false,
        public bool $isMatch = false,
        public ?string $periodLabel = null,
        public int $regularPeriods = 0,
        public ?string $venue = null,
        public SideLabels $sideLabels = SideLabels::HomeAndAway,
    ) {}

    public function isFinalRanking(): bool
    {
        return $this->scopeLabel === null;
    }
}
