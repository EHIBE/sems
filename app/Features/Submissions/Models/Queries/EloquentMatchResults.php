<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Scoring\Contracts\MatchResults;
use App\Features\Scoring\DTOs\MatchResultData;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Support\RawScore;

final readonly class EloquentMatchResults implements MatchResults
{
    public function forVersions(array $officialVersionIds): array
    {
        if ($officialVersionIds === []) {
            return [];
        }

        $roundByVersion = array_flip($officialVersionIds);
        $ranks = [];
        $scores = [];

        $entries = ResultEntry::query()
            ->whereIn('result_version_id', array_values($officialVersionIds))
            ->orderBy('id')
            ->get(['id', 'result_version_id', 'event_entry_id', 'rank', 'raw_score']);

        foreach ($entries as $entry) {
            $roundId = $roundByVersion[$entry->result_version_id];
            $ranks[$roundId][$entry->event_entry_id] = $entry->rank;
            $scores[$roundId][$entry->event_entry_id] = $entry->raw_score === null ? null : RawScore::fromStored((string) $entry->raw_score);
        }

        $results = [];

        foreach ($ranks as $roundId => $roundRanks) {
            $results[$roundId] = new MatchResultData($roundRanks, $scores[$roundId] ?? []);
        }

        return $results;
    }
}
