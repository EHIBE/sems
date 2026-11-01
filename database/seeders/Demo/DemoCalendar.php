<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Carbon\CarbonImmutable;

final readonly class DemoCalendar
{
    public const string TIMEZONE = 'Asia/Manila';

    public function __construct(public CarbonImmutable $firstDay) {}

    public static function around(CarbonImmutable $now): self
    {
        return new self($now->setTimezone(self::TIMEZONE)->startOfDay()->subDays(DemoScenario::TODAY_DAY));
    }

    public function day(int $day): CarbonImmutable
    {
        return $this->firstDay->addDays($day);
    }

    public function at(int $day, string $time): CarbonImmutable
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $time));

        return $this->day($day)->setTime($hour, $minute);
    }

    public function lastDay(): CarbonImmutable
    {
        return $this->day(DemoScenario::LAST_DAY);
    }
}
