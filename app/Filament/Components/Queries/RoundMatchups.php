<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\RoundSides;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

final class RoundMatchups
{
    /**
     * @var array<int, RoundData>
     */
    private array $known = [];

    /**
     * @var array<int, list<ResolvedSideData>>
     */
    private array $resolved = [];

    /**
     * @var array<int, array<int, EntryData>>
     */
    private array $entries = [];

    public function __construct(
        private readonly RoundCatalog $rounds,
        private readonly RoundSides $roundSides,
        private readonly EventCatalog $events,
    ) {}

    /**
     * @param  Collection<array-key, mixed>|Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>|null  $page  The rounds shown with the round, resolved together in one batch
     */
    public function text(Round $round, Collection|Paginator|CursorPaginator|null $page = null): string
    {
        $this->prime($page instanceof Collection ? $page->all() : ($page?->items() ?? []));
        $this->prime([$round]);

        $data = $this->known[$round->id] ?? null;

        if (! $data instanceof RoundData) {
            return '';
        }

        if (! $data->isMatch()) {
            $count = count($data->entryOrder);

            return $count.($count === 1 ? ' entry' : ' entries');
        }

        $sides = $this->sidesOf($round);

        if ($sides === []) {
            return 'No teams yet';
        }

        return implode(' vs ', array_map(static fn (array $side): string => $side['label'], $sides));
    }

    /**
     * @return list<array{side: int, label: string, entry: EntryData|null}>
     */
    public function sidesOf(Round $round): array
    {
        $this->prime([$round]);

        $data = $this->known[$round->id] ?? null;
        $sides = [];

        foreach ($this->resolved[$round->id] ?? [] as $side) {
            $entry = $side->eventEntryId === null || ! $data instanceof RoundData ? null : ($this->entries[$data->eventId][$side->eventEntryId] ?? null);
            $sides[] = ['side' => $side->side, 'label' => $this->label($side, $entry), 'entry' => $entry];
        }

        return $sides;
    }

    /**
     * @param  iterable<mixed>  $rounds
     */
    private function prime(iterable $rounds): void
    {
        $missing = [];

        foreach ($rounds as $round) {
            if ($round instanceof Round && ! isset($this->known[$round->id])) {
                $missing[$round->id] = $round->id;
            }
        }

        if ($missing === []) {
            return;
        }

        $found = $this->rounds->findMany(array_values($missing));
        $this->known += $found;
        $this->resolved += $this->roundSides->resolve($found);
        $this->loadEntries(array_values(array_unique(array_map(static fn (RoundData $round): int => $round->eventId, $found))));
    }

    /**
     * @param  list<int>  $eventIds
     */
    private function loadEntries(array $eventIds): void
    {
        $unknown = array_values(array_filter($eventIds, fn (int $eventId): bool => ! isset($this->entries[$eventId])));

        foreach ($unknown as $eventId) {
            $this->entries[$eventId] = [];
        }

        foreach ($unknown === [] ? [] : $this->events->entriesForEvents($unknown) as $eventId => $entries) {
            foreach ($entries as $entry) {
                $this->entries[$eventId][$entry->id] = $entry;
            }
        }
    }

    private function label(ResolvedSideData $side, ?EntryData $entry): string
    {
        if ($side->isResolved()) {
            return $entry instanceof EntryData ? $entry->teamCode : 'Unknown team';
        }

        return $side->placeholder ?? 'To be decided';
    }
}
