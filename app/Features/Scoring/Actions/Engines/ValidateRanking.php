<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\RankingViolationData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\RankingViolation;

final readonly class ValidateRanking
{
    /**
     * @return list<RankingViolationData>
     */
    public function execute(ValidateRankingInput $input): array
    {
        $violations = [];
        $entries = [];

        foreach ($input->entries as $entry) {
            if (isset($entries[$entry->entryId])) {
                $violations = $this->with($violations, $entry->entryId, RankingViolation::DuplicateEntry);

                continue;
            }

            $entries[$entry->entryId] = $entry;
        }

        $violations = $this->entryViolations($entries, $violations);
        $violations = $this->orderingViolations(
            $this->competingRanks($entries),
            $this->nonCompetingCount($entries),
            $input->forfeitPolicy,
            $violations,
        );

        return $this->sorted($violations);
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<string, RankingViolationData>  $violations
     * @return array<string, RankingViolationData>
     */
    private function entryViolations(array $entries, array $violations): array
    {
        foreach ($entries as $entryId => $entry) {
            $violation = $this->entryViolation($entry);

            if ($violation instanceof RankingViolation) {
                $violations = $this->with($violations, $entryId, $violation);
            }
        }

        return $violations;
    }

    private function entryViolation(EntryResultData $entry): ?RankingViolation
    {
        if (! $entry->status->isCompeting()) {
            return $entry->rank === null ? null : RankingViolation::UnexpectedRank;
        }

        if ($entry->rank === null) {
            return RankingViolation::MissingRank;
        }

        return $entry->rank < 1 ? RankingViolation::InvalidRank : null;
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @return array<int, int>
     */
    private function competingRanks(array $entries): array
    {
        $ranks = [];

        foreach ($entries as $entryId => $entry) {
            if ($entry->status->isCompeting() && $entry->rank !== null && $entry->rank >= 1) {
                $ranks[$entryId] = $entry->rank;
            }
        }

        return $ranks;
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     */
    private function nonCompetingCount(array $entries): int
    {
        return count(array_filter($entries, fn (EntryResultData $entry): bool => ! $entry->status->isCompeting()));
    }

    /**
     * @param  array<int, int>  $ranks
     * @param  array<string, RankingViolationData>  $violations
     * @return array<string, RankingViolationData>
     */
    private function orderingViolations(array $ranks, int $nonCompeting, ForfeitPolicy $policy, array $violations): array
    {
        $groups = [];

        foreach ($ranks as $entryId => $rank) {
            $groups[$rank][] = $entryId;
        }

        ksort($groups);

        $before = 0;
        $nextFreeRank = 1;

        foreach ($groups as $rank => $entryIds) {
            $size = count($entryIds);
            $vacated = $rank - 1 - $before;

            if (! $this->isValidGroup($rank, $vacated, $nextFreeRank, $nonCompeting, $policy)) {
                $violations = $this->withAll($violations, $entryIds, RankingViolation::NotCompetitionRanking);
            }

            $before += $size;
            $nextFreeRank = $rank + $size;
        }

        return $violations;
    }

    private function isValidGroup(int $rank, int $vacated, int $nextFreeRank, int $nonCompeting, ForfeitPolicy $policy): bool
    {
        return match ($policy) {
            ForfeitPolicy::CloseGap => $vacated === 0,
            ForfeitPolicy::KeepRank => $rank >= $nextFreeRank && $vacated <= $nonCompeting,
        };
    }

    /**
     * @param  array<string, RankingViolationData>  $violations
     * @param  list<int>  $entryIds
     * @return array<string, RankingViolationData>
     */
    private function withAll(array $violations, array $entryIds, RankingViolation $violation): array
    {
        foreach ($entryIds as $entryId) {
            $violations = $this->with($violations, $entryId, $violation);
        }

        return $violations;
    }

    /**
     * @param  array<string, RankingViolationData>  $violations
     * @return array<string, RankingViolationData>
     */
    private function with(array $violations, int $entryId, RankingViolation $violation): array
    {
        $violations["{$entryId}:{$violation->value}"] = new RankingViolationData($entryId, $violation);

        return $violations;
    }

    /**
     * @param  array<string, RankingViolationData>  $violations
     * @return list<RankingViolationData>
     */
    private function sorted(array $violations): array
    {
        $sorted = array_values($violations);

        usort(
            $sorted,
            fn (RankingViolationData $left, RankingViolationData $right): int => [$left->entryId ?? PHP_INT_MAX, $left->violation->value] <=> [$right->entryId ?? PHP_INT_MAX, $right->violation->value],
        );

        return $sorted;
    }
}
