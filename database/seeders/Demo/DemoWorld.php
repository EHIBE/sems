<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use RuntimeException;

final readonly class DemoWorld
{
    /**
     * @param  array<string, DemoEventRecord>  $events
     */
    public function __construct(
        public int $editionId,
        public DemoCast $cast,
        public DemoCalendar $calendar,
        public array $events,
    ) {}

    public function event(string $name): DemoEventRecord
    {
        return $this->events[$name] ?? throw new RuntimeException('The demo event '.$name.' is missing.');
    }
}
