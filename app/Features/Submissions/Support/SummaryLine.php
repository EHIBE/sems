<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class SummaryLine
{
    /**
     * @param  string|null  $score  The final score as shown, such as "84" or "12.345"
     * @param  list<int>|null  $periods  The score of each period, overtime last
     * @param  string|null  $color  The team's fill colour as a hex code
     */
    public function __construct(
        public string $code,
        public EntryStatus $status,
        public ?int $rank,
        public ?string $score = null,
        public ?array $periods = null,
        public ?string $color = null,
    ) {}
}
