<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use Carbon\CarbonImmutable;

final readonly class SummaryInput
{
    /**
     * @param  array<int, SummaryLine>  $lines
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
    ) {}
}
