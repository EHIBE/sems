<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Actions\TabulateRoundAction;
use App\Features\Judging\DTOs\TabulationData;
use App\Features\Judging\Exceptions\TabulationBlockedException;
use App\Features\Judging\Models\Tabulation;
use App\Shared\Authorization\ActorData;

final readonly class RoundTabulator
{
    public function __construct(
        private RoundProgress $progress,
        private TabulateRoundAction $tabulate,
    ) {}

    /**
     * @return TabulationData|null Null when the round is not complete yet, or when the tabulation was blocked and announced with TabulationBlocked
     */
    public function tabulateIfComplete(int $setupId, int $roundId): ?TabulationData
    {
        if (! $this->progress->snapshot($setupId, $roundId)->isComplete()) {
            return null;
        }

        try {
            return $this->tabulate->execute(ActorData::system(), $roundId);
        } catch (TabulationBlockedException) {
            return null;
        }
    }

    /**
     * Tabulates every complete round again, so a changed method replaces the ranking. A round whose inputs did not change is skipped by its inputs hash.
     *
     * @param  list<int>  $roundIds
     */
    public function tabulateAll(int $setupId, array $roundIds): void
    {
        foreach ($roundIds as $roundId) {
            $this->tabulateIfComplete($setupId, $roundId);
        }
    }

    /**
     * @param  list<int>  $roundIds
     */
    public function retryUntabulated(int $setupId, array $roundIds): void
    {
        if ($roundIds === []) {
            return;
        }

        $tabulated = Tabulation::query()->whereIn('round_id', $roundIds)->distinct()->get(['round_id'])
            ->map(static fn (Tabulation $tabulation): int => $tabulation->round_id)
            ->all();

        foreach (array_diff($roundIds, $tabulated) as $roundId) {
            $this->tabulateIfComplete($setupId, $roundId);
        }
    }
}
