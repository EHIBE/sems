<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;

final readonly class RoundSides
{
    public function __construct(
        private RoundCatalog $catalog,
        private RoundResults $results,
        private SideResolver $resolver,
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
            }
        }

        return $resolved;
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
