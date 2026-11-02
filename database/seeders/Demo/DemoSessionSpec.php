<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoSessionSpec
{
    public function __construct(
        public int $day,
        public string $startsAt,
        public ?string $endsAt,
        public ?string $venue,
        public ?string $label,
    ) {}
}
