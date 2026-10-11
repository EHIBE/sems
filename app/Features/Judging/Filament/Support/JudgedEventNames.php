<?php

declare(strict_types=1);

namespace App\Features\Judging\Filament\Support;

use App\Features\Events\Contracts\EventCatalog;

final class JudgedEventNames
{
    /**
     * @var array<int, string>|null
     */
    private ?array $names = null;

    public function __construct(private readonly EventCatalog $events) {}

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_keys($this->names());
    }

    public function name(int $eventId): string
    {
        return $this->names()[$eventId] ?? 'Event #'.$eventId;
    }

    /**
     * @return array<int, string>
     */
    private function names(): array
    {
        if ($this->names !== null) {
            return $this->names;
        }

        $this->names = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->isJudged) {
                $this->names[$event->id] = $event->name;
            }
        }

        return $this->names;
    }
}
