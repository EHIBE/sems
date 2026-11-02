<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Standings\DTOs\TieDecisionInput;
use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use Closure;

final readonly class TieBreakOrdering
{
    /**
     * @param  array<int, DepartmentTally>  $tallies
     * @param  array<int, TieBreakRuleData>  $rules
     * @param  array<int, TieDecisionInput>  $decisions
     * @return list<list<DepartmentTally>> Groups best first. Departments in one group are tied
     */
    public function order(array $tallies, array $rules, array $decisions): array
    {
        $ordered = $this->sortedById($tallies);

        if ($ordered === []) {
            return [];
        }

        $groups = $this->refine([$ordered], static fn (DepartmentTally $tally): int => -$tally->leadingValue());

        foreach ($this->sortedRules($rules) as $rule) {
            $groups = $this->apply($groups, $rule, $decisions);
        }

        $listsManual = array_any($rules, static fn (TieBreakRuleData $rule): bool => $rule->type === TieRuleType::Manual);

        return $listsManual ? $groups : $this->decide($groups, $decisions);
    }

    /**
     * @param  list<list<DepartmentTally>>  $groups
     * @param  array<int, TieDecisionInput>  $decisions
     * @return list<list<DepartmentTally>>
     */
    private function apply(array $groups, TieBreakRuleData $rule, array $decisions): array
    {
        return match ($rule->type) {
            TieRuleType::TotalPoints => $this->refine($groups, static fn (DepartmentTally $tally): int => -$tally->leadingValue()),
            TieRuleType::GoldCount => $this->refine($groups, static fn (DepartmentTally $tally): int => -$tally->gold()),
            TieRuleType::SilverCount => $this->refine($groups, static fn (DepartmentTally $tally): int => -$tally->silver()),
            TieRuleType::BronzeCount => $this->refine($groups, static fn (DepartmentTally $tally): int => -$tally->bronze()),
            TieRuleType::EventRank => $this->refine($groups, $this->eventRankKey($rule)),
            TieRuleType::CategoryPoints => $this->refine($groups, $this->categoryPointsKey($rule)),
            TieRuleType::FewerForfeits => $this->refine($groups, static fn (DepartmentTally $tally): int => $tally->forfeits()),
            TieRuleType::Manual => $this->decide($groups, $decisions),
        };
    }

    /**
     * @return Closure(DepartmentTally): int
     */
    private function eventRankKey(TieBreakRuleData $rule): Closure
    {
        $eventId = $rule->parameterEventId ?? throw InvalidStandingsInputException::ruleNeedsEvent($rule->position);

        return static fn (DepartmentTally $tally): int => $tally->bestRankIn($eventId) ?? PHP_INT_MAX;
    }

    /**
     * @return Closure(DepartmentTally): int
     */
    private function categoryPointsKey(TieBreakRuleData $rule): Closure
    {
        $categoryId = $rule->parameterCategoryId ?? throw InvalidStandingsInputException::ruleNeedsCategory($rule->position);

        return static fn (DepartmentTally $tally): int => -$tally->tenthsInCategory($categoryId);
    }

    /**
     * @param  list<list<DepartmentTally>>  $groups
     * @param  Closure(DepartmentTally): int  $key  Smaller is better
     * @return list<list<DepartmentTally>>
     */
    private function refine(array $groups, Closure $key): array
    {
        $refined = [];

        foreach ($groups as $group) {
            foreach ($this->split($group, $key) as $part) {
                $refined[] = $part;
            }
        }

        return $refined;
    }

    /**
     * @param  list<DepartmentTally>  $group
     * @param  Closure(DepartmentTally): int  $key
     * @return list<list<DepartmentTally>>
     */
    private function split(array $group, Closure $key): array
    {
        if (count($group) < 2) {
            return [$group];
        }

        usort($group, static fn (DepartmentTally $left, DepartmentTally $right): int => $key($left) <=> $key($right));

        $parts = [];
        $current = [];
        $currentKey = null;

        foreach ($group as $tally) {
            $value = $key($tally);

            if ($current !== [] && $value !== $currentKey) {
                $parts[] = $current;
                $current = [];
            }

            $current[] = $tally;
            $currentKey = $value;
        }

        $parts[] = $current;

        return $parts;
    }

    /**
     * @param  list<list<DepartmentTally>>  $groups
     * @param  array<int, TieDecisionInput>  $decisions
     * @return list<list<DepartmentTally>>
     */
    private function decide(array $groups, array $decisions): array
    {
        $bySet = $this->decisionsBySet($decisions);
        $decided = [];

        foreach ($groups as $group) {
            $decision = count($group) > 1 ? ($bySet[$this->groupKey($group)] ?? null) : null;

            if (! $decision instanceof TieDecisionInput) {
                $decided[] = $group;

                continue;
            }

            foreach ($this->inDecidedOrder($group, $decision) as $tally) {
                $decided[] = [$tally];
            }
        }

        return $decided;
    }

    /**
     * @param  array<int, TieDecisionInput>  $decisions
     * @return array<string, TieDecisionInput> The decision with the highest id wins when several cover one set
     */
    private function decisionsBySet(array $decisions): array
    {
        $sorted = array_values($decisions);

        usort($sorted, static fn (TieDecisionInput $left, TieDecisionInput $right): int => $left->id <=> $right->id);

        $bySet = [];

        foreach ($sorted as $decision) {
            $this->assertOrdersExactlyItsDepartments($decision);

            $bySet[$this->setKey($decision->departmentIds)] = $decision;
        }

        return $bySet;
    }

    private function assertOrdersExactlyItsDepartments(TieDecisionInput $decision): void
    {
        $departmentIds = array_values($decision->departmentIds);
        $decidedOrder = array_values($decision->decidedOrder);

        sort($departmentIds);
        sort($decidedOrder);

        if (count($departmentIds) < 2 || count(array_unique($departmentIds)) !== count($departmentIds) || $departmentIds !== $decidedOrder) {
            throw InvalidStandingsInputException::invalidDecision($decision->id);
        }
    }

    /**
     * @param  list<DepartmentTally>  $group
     * @return list<DepartmentTally>
     */
    private function inDecidedOrder(array $group, TieDecisionInput $decision): array
    {
        $byId = [];

        foreach ($group as $tally) {
            $byId[$tally->department->id] = $tally;
        }

        $ordered = [];

        foreach ($decision->decidedOrder as $departmentId) {
            $ordered[] = $byId[$departmentId] ?? throw InvalidStandingsInputException::invalidDecision($decision->id);
        }

        return $ordered;
    }

    /**
     * @param  list<DepartmentTally>  $group
     */
    private function groupKey(array $group): string
    {
        return $this->setKey(array_map(static fn (DepartmentTally $tally): int => $tally->department->id, $group));
    }

    /**
     * @param  array<int, int>  $departmentIds
     */
    private function setKey(array $departmentIds): string
    {
        $ids = array_values($departmentIds);

        sort($ids);

        return implode(',', $ids);
    }

    /**
     * @param  array<int, DepartmentTally>  $tallies
     * @return list<DepartmentTally>
     */
    private function sortedById(array $tallies): array
    {
        $sorted = array_values($tallies);

        usort($sorted, static fn (DepartmentTally $left, DepartmentTally $right): int => $left->department->id <=> $right->department->id);

        return $sorted;
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     * @return list<TieBreakRuleData>
     */
    private function sortedRules(array $rules): array
    {
        $sorted = array_values($rules);

        usort($sorted, static fn (TieBreakRuleData $left, TieBreakRuleData $right): int => [$left->position, $left->type->value, $left->parameterEventId ?? 0, $left->parameterCategoryId ?? 0]
            <=> [$right->position, $right->type->value, $right->parameterEventId ?? 0, $right->parameterCategoryId ?? 0]);

        return $sorted;
    }
}
