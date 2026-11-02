<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class StandingRowData
{
    /**
     * @param  array<int, EventPointsLineData>  $lines  Per-event breakdown, ordered by event id
     * @param  int|null  $scoreHundredths  Overall score in hundredths of a percent, null for accumulated points
     * @param  array<int, CategoryScoreData>  $categoryScores  Per-category breakdown of the overall score, empty for accumulated points
     */
    public function __construct(
        public int $departmentId,
        public string $departmentCode,
        public string $departmentName,
        public string $teamName,
        public ?string $colorFill,
        public ?string $colorText,
        public ?string $colorOutline,
        public int $rank,
        public int $totalPointsTenths,
        public int $gold,
        public int $silver,
        public int $bronze,
        public int $eventsCounted,
        public int $forfeitCount,
        public bool $tied,
        public array $lines,
        public ?int $scoreHundredths = null,
        public array $categoryScores = [],
    ) {}
}
