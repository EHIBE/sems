<?php

declare(strict_types=1);

namespace App\Features\Scoring\Filament\Ssg\Support;

use App\Features\Events\Contracts\EventCatalog;

final class CurrentEditionEvents
{
    /**
     * @var array<int, string>|null
     */
    private ?array $current = null;

    /**
     * @var array<int, string>
     */
    private array $lookedUp = [];

    public function __construct(private readonly EventCatalog $events) {}

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_keys($this->current());
    }

    public function name(int $eventId): string
    {
        $current = $this->current();

        return $current[$eventId] ?? $this->lookedUp[$eventId] ??= $this->events->find($eventId)->name ?? 'Event #'.$eventId;
    }

    /**
     * @return array<int, string>
     */
    private function current(): array
    {
        if ($this->current !== null) {
            return $this->current;
        }

        $this->current = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            $this->current[$event->id] = $event->name;
        }

        return $this->current;
    }
}
