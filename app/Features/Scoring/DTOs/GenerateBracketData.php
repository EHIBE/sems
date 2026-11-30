<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class GenerateBracketData
{
    /**
     * @param  list<int>  $seeding  Every active entry of the event once, seed 1 first
     */
    public function __construct(
        public int $eventId,
        public array $seeding,
        public bool $withThirdPlace = false,
    ) {}
}
