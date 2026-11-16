<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Submissions\Models\ResultVersion;

final class ResultListingContext
{
    public const string FINAL_RANKING = 'Final ranking';

    public const string SYSTEM = 'System';

    /**
     * @var array<int, EventData>|null
     */
    private ?array $events = null;

    /**
     * @var array<int, array<int, string>>
     */
    private array $entryCodes = [];

    /**
     * @var array<int, array<int, string>>
     */
    private array $roundNames = [];

    /**
     * @var array<int, string>
     */
    private array $actorNames = [];

    public function __construct(
        private readonly EventCatalog $catalog,
        private readonly RoundCatalog $rounds,
        private readonly ActorLookup $actors,
    ) {}

    /**
     * @return list<int>
     */
    public function eventIds(): array
    {
        return array_keys($this->events());
    }

    public function editionIsRehearsal(): bool
    {
        foreach ($this->events() as $event) {
            return $event->editionIsRehearsal;
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function eventOptions(): array
    {
        $options = [];

        foreach ($this->events() as $event) {
            $options[$event->id] = $event->name;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function categoryOptions(): array
    {
        $options = [];

        foreach ($this->events() as $event) {
            $options[$event->categoryId] = $event->categoryName;
        }

        asort($options);

        return $options;
    }

    /**
     * @return list<int>
     */
    public function eventIdsInCategory(int $categoryId): array
    {
        $ids = [];

        foreach ($this->events() as $event) {
            if ($event->categoryId === $categoryId) {
                $ids[] = $event->id;
            }
        }

        return $ids;
    }

    public function eventName(int $eventId): string
    {
        $event = $this->events()[$eventId] ?? null;

        return $event instanceof EventData ? $event->name : 'Event #'.$eventId;
    }

    public function categoryName(int $eventId): string
    {
        $event = $this->events()[$eventId] ?? null;

        return $event instanceof EventData ? $event->categoryName : '';
    }

    public function scopeLabel(int $eventId, ?int $roundId): string
    {
        if ($roundId === null) {
            return self::FINAL_RANKING;
        }

        return $this->roundNamesOf($eventId)[$roundId] ?? 'Round #'.$roundId;
    }

    /**
     * @return array<int, string> Team code of each entry of the event, keyed by event entry id
     */
    public function entryCodes(int $eventId): array
    {
        if (! isset($this->entryCodes[$eventId])) {
            $eventIds = $this->withEditionEvents($eventId);
            $entries = $this->catalog->entriesForEvents($eventIds);

            foreach ($eventIds as $id) {
                $this->entryCodes[$id] = [];

                foreach ($entries[$id] ?? [] as $entry) {
                    $this->entryCodes[$id][$entry->id] = $this->codeOf($entry);
                }
            }
        }

        return $this->entryCodes[$eventId];
    }

    public function actorName(?int $userId): string
    {
        if ($userId === null) {
            return self::SYSTEM;
        }

        if (! isset($this->actorNames[$userId])) {
            $this->load([$userId]);
        }

        return $this->actorNames[$userId] ?? 'User #'.$userId;
    }

    /**
     * @param  iterable<ResultVersion>  $versions
     */
    public function preload(iterable $versions): void
    {
        $missing = [];

        foreach ($versions as $version) {
            if ($version->created_by !== null && ! isset($this->actorNames[$version->created_by])) {
                $missing[$version->created_by] = $version->created_by;
            }
        }

        $this->load(array_values($missing));
    }

    /**
     * @return array<int, string>
     */
    private function roundNamesOf(int $eventId): array
    {
        if (! isset($this->roundNames[$eventId])) {
            $eventIds = $this->withEditionEvents($eventId);
            $rounds = $this->rounds->forEvents($eventIds);

            foreach ($eventIds as $id) {
                $this->roundNames[$id] = [];

                foreach ($rounds[$id] ?? [] as $round) {
                    $this->roundNames[$id][$round->id] = $round->name;
                }
            }
        }

        return $this->roundNames[$eventId];
    }

    /**
     * @param  list<int>  $userIds
     */
    private function load(array $userIds): void
    {
        if ($userIds === []) {
            return;
        }

        foreach ($this->actors->byIds($userIds) as $id => $actor) {
            $this->actorNames[$id] = $actor->name;
        }
    }

    /**
     * @return list<int>
     */
    private function withEditionEvents(int $eventId): array
    {
        return array_values(array_unique([...$this->eventIds(), $eventId]));
    }

    private function codeOf(EntryData $entry): string
    {
        return $entry->label === null ? $entry->teamCode : $entry->teamCode.' ('.$entry->label.')';
    }

    /**
     * @return array<int, EventData>
     */
    private function events(): array
    {
        if ($this->events === null) {
            $this->events = [];

            foreach ($this->catalog->forCurrentEdition() as $event) {
                $this->events[$event->id] = $event;
            }
        }

        return $this->events;
    }
}
