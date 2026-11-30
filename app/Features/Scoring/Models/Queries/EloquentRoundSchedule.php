<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\DTOs\MatchupSideData;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\RoundSides;
use App\Features\Scoring\Support\SkippedRounds;

final readonly class EloquentRoundSchedule implements RoundSchedule
{
    public function __construct(
        private RoundCatalog $rounds,
        private RoundSides $sides,
        private SkippedRounds $skipped,
    ) {}

    public function forEvents(array $eventIds): array
    {
        $byEvent = $this->rounds->forEvents($eventIds);
        $all = [];

        foreach ($byEvent as $rounds) {
            foreach ($rounds as $round) {
                $all[$round->id] = $round;
            }
        }

        $resolved = $this->sides->resolve($all);
        $notNeeded = $this->skipped->notNeeded($all);
        $scheduled = [];

        foreach ($byEvent as $eventId => $rounds) {
            foreach ($rounds as $round) {
                if (in_array($round->id, $notNeeded, true)) {
                    continue;
                }

                $scheduled[$eventId][] = $this->scheduled($round, $resolved[$round->id] ?? []);
            }
        }

        return $scheduled;
    }

    public function findMany(array $roundIds): array
    {
        $rounds = $this->rounds->findMany($roundIds);
        $resolved = $this->sides->resolve($rounds);
        $scheduled = [];

        foreach ($rounds as $round) {
            $scheduled[$round->id] = $this->scheduled($round, $resolved[$round->id] ?? []);
        }

        return $scheduled;
    }

    public function spans(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $spans = [];

        $rows = Round::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->whereNotNull('starts_at')
            ->groupBy('event_id')
            ->selectRaw('event_id, min(starts_at) as first_starts_at, max(coalesce(ends_at, starts_at)) as last_ends_at, min(day_number) as first_day, max(day_number) as last_day')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $span = EventSpanData::fromAggregate($row);

            if ($span instanceof EventSpanData && is_numeric($row->event_id)) {
                $spans[(int) $row->event_id] = $span;
            }
        }

        return $spans;
    }

    /**
     * @param  list<ResolvedSideData>  $sides
     */
    private function scheduled(RoundData $round, array $sides): ScheduledRoundData
    {
        return new ScheduledRoundData(
            id: $round->id,
            eventId: $round->eventId,
            name: $round->name,
            sequence: $round->sequence,
            isMatch: $round->isMatch(),
            isJudged: $round->kind === RoundKind::Judged,
            venueId: $round->venueId,
            startsAt: $round->startsAt,
            endsAt: $round->endsAt,
            dayNumber: $round->dayNumber,
            officialVersionId: $round->officialVersionId,
            sides: array_map(
                static fn (ResolvedSideData $side): MatchupSideData => new MatchupSideData($side->side, $side->eventEntryId, $side->placeholder),
                $sides,
            ),
        );
    }
}
