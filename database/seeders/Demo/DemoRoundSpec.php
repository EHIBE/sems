<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoRoundSpec
{
    /**
     * @param  array<string, int>|null  $ranks
     */
    public function __construct(
        public string $name,
        public int $sequence,
        public int $day,
        public ?array $ranks,
    ) {}
}
