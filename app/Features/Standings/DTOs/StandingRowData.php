<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class StandingRowData
{
    /**
     * @param  array<int, EventPointsLineData>  $lines  Per-event breakdown, ordered by event id
     * @param  int|null  $scoreHundredths  Overall score in hundredths of a percent, null for accumulated points
     * @param  array<int, CategoryScoreData>  $categoryScores  Per-category breakdown of the overall score, empty for accumulated points
     * @param  int  $additionsTenths  Active additions in tenths, already counted in the total
     * @param  array<string, int>  $additionsByDay  Additions in tenths keyed by awarded Manila day, oldest first
     * @param  array<string, int>  $categoryDeductionsByDay  Category total deductions in tenths keyed by the Manila day they count on, oldest first, already taken from the total
     * @param  array<int, int>  $categoryDeductions  Category total deductions in tenths keyed by category id, already taken from the total
     */
    public function __construct(
        public int $teamId,
        public string $teamCode,
        public string $teamName,
        public string $squadName,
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
        public int $additionsTenths = 0,
        public array $additionsByDay = [],
        public array $categoryDeductionsByDay = [],
        public array $categoryDeductions = [],
    ) {}
}
