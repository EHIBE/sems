<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\MatchOutcomeData;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\ScopeStatus;

final readonly class EloquentRoundResults implements RoundResults
{
    public function __construct(private ScopeStatus $scopes) {}

    public function outcomes(array $officialVersionIds): array
    {
        if ($officialVersionIds === []) {
            return [];
        }

        $roundByVersion = array_flip($officialVersionIds);
        $entriesByVersion = [];

        $entries = ResultEntry::query()
            ->whereIn('result_version_id', array_values($officialVersionIds))
            ->orderBy('id')
            ->get(['id', 'result_version_id', 'event_entry_id', 'rank']);

        foreach ($entries as $entry) {
            $entriesByVersion[$entry->result_version_id][] = $entry;
        }

        $outcomes = [];

        foreach ($entriesByVersion as $versionId => $versionEntries) {
            $outcome = $this->outcome($versionEntries);

            if ($outcome instanceof MatchOutcomeData) {
                $outcomes[$roundByVersion[$versionId]] = $outcome;
            }
        }

        return $outcomes;
    }

    public function withResults(array $roundIds): array
    {
        if ($roundIds === []) {
            return [];
        }

        $ids = [];

        $rows = ResultVersion::query()
            ->whereIn('round_id', $roundIds)
            ->whereIn('state', $this->scopes->blockingStates())
            ->distinct()
            ->pluck('round_id');

        foreach ($rows as $roundId) {
            if (is_int($roundId)) {
                $ids[] = $roundId;
            }
        }

        return $ids;
    }

    /**
     * @param  list<ResultEntry>  $entries
     */
    private function outcome(array $entries): ?MatchOutcomeData
    {
        if (count($entries) !== 2) {
            return null;
        }

        [$first, $second] = $entries;

        if ($first->rank === 1 && $second->rank !== 1) {
            return new MatchOutcomeData($first->event_entry_id, $second->event_entry_id);
        }

        if ($second->rank === 1 && $first->rank !== 1) {
            return new MatchOutcomeData($second->event_entry_id, $first->event_entry_id);
        }

        return null;
    }
}
