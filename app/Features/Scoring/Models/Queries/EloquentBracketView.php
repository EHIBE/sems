<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Scoring\Actions\Engines\ResolveBracket;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\Contracts\MatchResults;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\ResolveBracketInput;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\PlanRounds;

final readonly class EloquentBracketView implements BracketView
{
    private const array COLUMNS = ['id', 'event_id', 'name', 'sequence', 'kind', 'official_version_id', 'entry_order', 'format', 'bracket', 'bracket_round', 'bracket_position', 'is_conditional', 'is_tiebreaker', 'weight', 'venue_id', 'starts_at', 'ends_at', 'day_number'];

    public function __construct(
        private EventCatalog $events,
        private MatchResults $results,
        private RoundResults $roundResults,
        private ResolveBracket $resolve,
    ) {}

    public function forEvent(int $eventId, array $picks = []): BracketViewData
    {
        $rounds = array_values(Round::query()
            ->where('event_id', $eventId)
            ->whereNotNull('bracket')
            ->with('sides:id,round_id,side,event_entry_id,source_round_id,source_outcome')
            ->orderBy('sequence')
            ->get(self::COLUMNS)
            ->map(static fn (Round $round): RoundData => $round->toData())
            ->all());

        $officialVersionIds = [];
        $roundIds = [];

        foreach ($rounds as $round) {
            $roundIds[] = $round->id;

            if ($round->officialVersionId !== null) {
                $officialVersionIds[$round->id] = $round->officialVersionId;
            }
        }

        $withResults = $roundIds === [] ? [] : $this->roundResults->withResults($roundIds);
        $awaiting = array_values(array_diff($withResults, array_keys($officialVersionIds)));

        return $this->resolve->execute(new ResolveBracketInput(
            $rounds,
            $this->entryIds($eventId),
            $this->results->forVersions($officialVersionIds),
            $awaiting,
            $picks,
        ));
    }

    public function preview(int $eventId, BracketPlanData $plan, array $entryIds, array $picks = []): BracketViewData
    {
        return $this->resolve->execute(new ResolveBracketInput(PlanRounds::from($plan, $eventId), $entryIds, picks: $picks));
    }

    /**
     * @return list<int>
     */
    private function entryIds(int $eventId): array
    {
        return array_values(array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($eventId)));
    }
}
