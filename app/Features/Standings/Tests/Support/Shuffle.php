<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\StandingEventInput;

final class Shuffle
{
    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed & 0x7FFFFFFF;

        for ($warmUp = 0; $warmUp < 4; $warmUp++) {
            $this->below(2);
        }
    }

    public function below(int $bound): int
    {
        $this->state = ($this->state * 1103515245 + 12345) & 0x7FFFFFFF;

        return ($this->state >> 8) % $bound;
    }

    public function between(int $min, int $max): int
    {
        return $min + $this->below($max - $min + 1);
    }

    public function chance(int $percent): bool
    {
        return $this->below(100) < $percent;
    }

    /**
     * @template TValue
     *
     * @param  array<int, TValue>  $items
     * @return list<TValue>
     */
    public function list(array $items): array
    {
        $items = array_values($items);

        for ($index = count($items) - 1; $index > 0; $index--) {
            $swap = $this->below($index + 1);
            [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
        }

        return array_values($items);
    }

    /**
     * @param  array<int, int>  $items
     * @return array<int, int>
     */
    public function keyed(array $items): array
    {
        $keyed = [];

        foreach ($this->list(array_keys($items)) as $key) {
            $keyed[$key] = $items[$key];
        }

        return $keyed;
    }

    public function input(ComputeStandingsInput $input): ComputeStandingsInput
    {
        return new ComputeStandingsInput(
            $input->view,
            $this->list($input->departments),
            $this->list(array_map($this->event(...), $input->events)),
            $this->list($input->rules),
            $this->list($input->tieDecisions),
        );
    }

    private function event(StandingEventInput $event): StandingEventInput
    {
        return new StandingEventInput(
            eventId: $event->eventId,
            eventName: $event->eventName,
            categoryId: $event->categoryId,
            categoryName: $event->categoryName,
            tiePolicy: $event->tiePolicy,
            forfeitPolicy: $event->forfeitPolicy,
            tenthsByRank: $this->keyed($event->tenthsByRank),
            departmentByEntry: $this->keyed($event->departmentByEntry),
            versionId: $event->versionId,
            versionNumber: $event->versionNumber,
            corrected: $event->corrected,
            releasedAt: $event->releasedAt,
            entries: $this->list($event->entries),
            previousEntries: $this->list($event->previousEntries),
        );
    }
}
