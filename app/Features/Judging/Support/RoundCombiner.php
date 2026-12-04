<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\Actions\Engines\CombineRoundScores;
use App\Features\Judging\DTOs\RoundScoreInput;
use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\Exceptions\TabulationBlockedException;
use App\Features\Judging\Models\Tabulation;
use App\Features\Scoring\DTOs\RoundData;

final readonly class RoundCombiner
{
    public function __construct(private CombineRoundScores $engine) {}

    /**
     * @param  list<RoundData>  $rounds  The judged rounds of the event
     * @return array<int, Tabulation> The latest tabulation of every round but the current one, keyed by round id
     */
    public function earlier(array $rounds, int $currentRoundId): array
    {
        $ids = [];

        foreach ($rounds as $round) {
            if ($round->id !== $currentRoundId) {
                $ids[] = $round->id;
            }
        }

        $latest = [];

        foreach (Tabulation::query()->whereIn('round_id', $ids)->orderBy('id')->get() as $tabulation) {
            $latest[$tabulation->round_id] = $tabulation;
        }

        foreach ($ids as $id) {
            if (! isset($latest[$id])) {
                throw TabulationBlockedException::roundsPending();
            }
        }

        return $latest;
    }

    /**
     * @param  array<int, Tabulation>  $earlier
     */
    public function hash(string $inputsHash, array $earlier): string
    {
        return hash('sha256', $inputsHash.'|'.implode(',', array_map(static fn (Tabulation $tabulation): int => $tabulation->id, $earlier)));
    }

    /**
     * @param  list<int>  $entryIds
     * @param  list<RoundData>  $rounds
     * @param  array<int, Tabulation>  $earlier
     * @return list<TabulatedEntry>
     */
    public function combine(RoundRule $rule, array $entryIds, array $rounds, array $earlier, int $currentRoundId, TabulationResult $own): array
    {
        $inputs = [];

        foreach ($rounds as $round) {
            $inputs[] = new RoundScoreInput(
                $round->id,
                $round->weight,
                $round->id === $currentRoundId ? $this->ownTotals($own) : $this->storedTotals($earlier[$round->id]),
            );
        }

        return $this->engine->execute($rule, $entryIds, $inputs);
    }

    /**
     * @return array<int, int>
     */
    private function storedTotals(Tabulation $tabulation): array
    {
        $totals = [];

        $entries = $tabulation->output['entries'] ?? null;

        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (is_array($entry) && is_int($entry['entry_id'] ?? null) && is_int($entry['total_thousandths'] ?? null)) {
                $totals[$entry['entry_id']] = $entry['total_thousandths'];
            }
        }

        return $totals;
    }

    /**
     * @return array<int, int>
     */
    private function ownTotals(TabulationResult $own): array
    {
        $totals = [];

        foreach ($own->entries as $entry) {
            $totals[$entry->entryId] = $entry->totalThousandths;
        }

        return $totals;
    }
}
