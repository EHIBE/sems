<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

use Carbon\CarbonImmutable;

final readonly class BoardResult
{
    /**
     * @param  list<array{rank: int, code: string}>  $ranks
     */
    public function __construct(
        public string $event,
        public string $category,
        public array $ranks,
        public CarbonImmutable $releasedAt,
        public bool $isCorrected,
    ) {}
}
