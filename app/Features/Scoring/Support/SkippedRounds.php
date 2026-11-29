<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;

final readonly class SkippedRounds
{
    public function __construct(
        private RoundCatalog $catalog,
        private RoundSides $sides,
    ) {}

    /**
     * @param  array<int, RoundData>  $rounds
     * @return list<int> The conditional rounds that will not be played: a grand final reset after the winners champion won the grand final
     */
    public function notNeeded(array $rounds): array
    {
        $resets = array_filter($rounds, static fn (RoundData $round): bool => $round->isConditional && ($round->sides[0]->sourceRoundId ?? null) !== null);

        if ($resets === []) {
            return [];
        }

        $known = [];

        foreach ($rounds as $round) {
            $known[$round->id] = $round;
        }

        $finalIds = array_values(array_map(static fn (RoundData $reset): int => $reset->sides[0]->sourceRoundId ?? 0, $resets));

        $missing = array_values(array_diff($finalIds, array_keys($known)));

        foreach ($missing === [] ? [] : $this->catalog->findMany($missing) as $final) {
            $known[$final->id] = $final;
        }

        $resolved = $this->sides->resolve([...array_values($resets), ...array_values(array_intersect_key($known, array_flip($finalIds)))]);
        $skipped = [];

        foreach ($resets as $reset) {
            $finalWinner = $resolved[$reset->id][0]->eventEntryId ?? null;
            $winnersChampion = $resolved[$reset->sides[0]->sourceRoundId ?? 0][0]->eventEntryId ?? null;

            if ($finalWinner !== null && $finalWinner === $winnersChampion) {
                $skipped[] = $reset->id;
            }
        }

        return $skipped;
    }
}
