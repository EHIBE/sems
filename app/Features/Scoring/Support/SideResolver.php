<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\DTOs\MatchOutcomeData;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\SideOutcome;

final readonly class SideResolver
{
    /**
     * @param  array<int, RoundData>  $sourceRounds  The rounds the sides may name, keyed by id
     * @param  array<int, MatchOutcomeData>  $outcomes  The decided outcome of each source round, keyed by round id
     * @return list<ResolvedSideData>
     */
    public function resolve(RoundData $round, array $sourceRounds, array $outcomes): array
    {
        $resolved = [];

        foreach ($round->sides as $side) {
            $resolved[] = $this->side($side, $sourceRounds, $outcomes);
        }

        return $resolved;
    }

    /**
     * @param  array<int, RoundData>  $sourceRounds
     * @param  array<int, MatchOutcomeData>  $outcomes
     */
    private function side(RoundSideData $side, array $sourceRounds, array $outcomes): ResolvedSideData
    {
        if ($side->sourceRoundId === null || ! $side->sourceOutcome instanceof SideOutcome) {
            return new ResolvedSideData($side->side, $side->eventEntryId, null);
        }

        $sourceName = isset($sourceRounds[$side->sourceRoundId]) ? $sourceRounds[$side->sourceRoundId]->name : 'an earlier round';
        $outcome = $outcomes[$side->sourceRoundId] ?? null;

        return new ResolvedSideData(
            $side->side,
            $outcome?->entryFor($side->sourceOutcome),
            $side->sourceOutcome->placeholder($sourceName),
        );
    }
}
