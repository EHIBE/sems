<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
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
    private array $entryColors = [];

    /**
     * @var array<int, array<int, RoundData>>
     */
    private array $rounds = [];

    /**
     * @var array<int, string>|null
     */
    private ?array $venueNames = null;

    /**
     * @var array<int, string>
     */
    private array $actorNames = [];

    public function __construct(
        private readonly EventCatalog $catalog,
        private readonly RoundCatalog $roundCatalog,
        private readonly ActorLookup $actors,
        private readonly VenueList $venues,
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

        return $this->round($eventId, $roundId)->name ?? 'Round #'.$roundId;
    }

    public function round(int $eventId, int $roundId): ?RoundData
    {
        return $this->roundsOf($eventId)[$roundId] ?? null;
    }

    public function matchSettings(int $eventId): MatchSettingsData
    {
        return ($this->events()[$eventId] ?? null)->match ?? new MatchSettingsData;
    }

    public function venueName(?int $venueId): ?string
    {
        if ($venueId === null) {
            return null;
        }

        if ($this->venueNames === null) {
            $this->venueNames = [];

            foreach ($this->venues->all() as $venue) {
                $this->venueNames[$venue->id] = $venue->name;
            }
        }

        return $this->venueNames[$venueId] ?? null;
    }

    /**
     * @return array<int, string> The fill colour of each entry's team, keyed by event entry id
     */
    public function entryColors(int $eventId): array
    {
        $this->entryCodes($eventId);

        return $this->entryColors[$eventId];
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
                $this->entryColors[$id] = [];

                foreach ($entries[$id] ?? [] as $entry) {
                    $this->entryCodes[$id][$entry->id] = $this->codeOf($entry);

                    if ($entry->colorFill !== null) {
                        $this->entryColors[$id][$entry->id] = $entry->colorFill;
                    }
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
     * @return array<int, RoundData>
     */
    private function roundsOf(int $eventId): array
    {
        if (! isset($this->rounds[$eventId])) {
            $eventIds = $this->withEditionEvents($eventId);
            $rounds = $this->roundCatalog->forEvents($eventIds);

            foreach ($eventIds as $id) {
                $this->rounds[$id] = [];

                foreach ($rounds[$id] ?? [] as $round) {
                    $this->rounds[$id][$round->id] = $round;
                }
            }
        }

        return $this->rounds[$eventId];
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
        return $entry->code();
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
