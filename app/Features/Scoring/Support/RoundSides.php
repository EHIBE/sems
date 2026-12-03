<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\BracketSide;

final readonly class RoundSides
{
    public function __construct(
        private RoundCatalog $catalog,
        private RoundResults $results,
        private SideResolver $resolver,
        private BracketView $bracket,
    ) {}

    /**
     * @param  array<int, RoundData>  $rounds
     * @return array<int, list<ResolvedSideData>> The resolved sides of each match round, keyed by round id
     */
    public function resolve(array $rounds): array
    {
        $known = [];

        foreach ($rounds as $round) {
            $known[$round->id] = $round;
        }

        $sources = $this->sources($known);
        $officialVersionIds = [];

        foreach ($sources as $source) {
            if ($source->officialVersionId !== null) {
                $officialVersionIds[$source->id] = $source->officialVersionId;
            }
        }

        $outcomes = $officialVersionIds === [] ? [] : $this->results->outcomes($officialVersionIds);
        $resolved = [];

        foreach ($known as $round) {
            if ($round->sides !== []) {
                $resolved[$round->id] = $this->resolver->resolve($round, $sources, $outcomes);
            } elseif ($round->bracket === BracketSide::Final) {
                $resolved[$round->id] = $this->leagueFinal($round);
            }
        }

        return $resolved;
    }

    /**
     * @return list<ResolvedSideData> League ranks 1 and 2 from the approved league matches, read through the bracket
     */
    private function leagueFinal(RoundData $round): array
    {
        $match = array_find($this->bracket->forEvent($round->eventId)->matches, static fn (BracketMatchViewData $candidate): bool => $candidate->roundId === $round->id);

        return [
            new ResolvedSideData(RoundSideData::FIRST, $match?->first->entryId, $match?->first->placeholder ?? LeagueFinal::placeholder(1)),
            new ResolvedSideData(RoundSideData::SECOND, $match?->second->entryId, $match?->second->placeholder ?? LeagueFinal::placeholder(2)),
        ];
    }

    /**
     * @param  array<int, RoundData>  $known
     * @return array<int, RoundData>
     */
    private function sources(array $known): array
    {
        $sourceIds = [];

        foreach ($known as $round) {
            foreach ($round->sides as $side) {
                if ($side->sourceRoundId !== null) {
                    $sourceIds[$side->sourceRoundId] = $side->sourceRoundId;
                }
            }
        }

        $missing = array_values(array_diff_key($sourceIds, $known));
        $sources = array_intersect_key($known, $sourceIds);

        foreach ($missing === [] ? [] : $this->catalog->findMany($missing) as $round) {
            $sources[$round->id] = $round;
        }

        return $sources;
    }
}
