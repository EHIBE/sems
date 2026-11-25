<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoSessionSpec
{
    /**
     * @param  list<string>  $teams  Codes of the teams that play in the session, empty when every entered team takes part
     */
    public function __construct(
        public int $day,
        public string $startsAt,
        public ?string $endsAt,
        public ?string $venue,
        public ?string $label,
        public array $teams = [],
    ) {}
}
