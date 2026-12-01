<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Standings\Enums\DayStatus;
use Carbon\CarbonImmutable;

final readonly class DayPointsData
{
    /**
     * @param  list<DayOptionData>  $days  Every day with a scheduled scored event or an addition, oldest first
     * @param  list<DayPointsRowData>  $rows  Best running total first
     * @param  list<string>  $openEvents  Scored events of the day without an official final ranking or still scheduled to run
     * @param  list<string>  $unscheduledEvents  Scored events with no round or session time, counted on no day
     */
    public function __construct(
        public array $days,
        public ?string $day,
        public DayStatus $status,
        public array $rows,
        public array $openEvents,
        public array $unscheduledEvents,
        public ?CarbonImmutable $finalAt,
        public ?CarbonImmutable $computedAt,
        public bool $isPercentage,
    ) {}

    public function dayLabel(): string
    {
        foreach ($this->days as $option) {
            if ($option->date === $this->day) {
                return $option->label;
            }
        }

        return '';
    }
}
