<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

final readonly class BoardStanding
{
    public function __construct(
        public int $rank,
        public string $code,
        public string $name,
        public float $points,
        public ?float $scorePercent,
        public int $gold,
        public int $silver,
        public int $bronze,
        public int $eventsCounted,
        public bool $isTied,
    ) {}
}
