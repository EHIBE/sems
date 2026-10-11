<?php

declare(strict_types=1);

namespace App\Features\Editions\Support;

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;

final readonly class TieBreakRulesValidator
{
    public const int MAX_RULES = 100;

    public function __construct(private TieBreakParameterOptions $options) {}

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    public function validate(int $editionId, array $rules): void
    {
        $rules = array_values($rules);

        $this->assertShape($rules);
        $this->assertParametersExist($editionId, $rules);
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    private function assertShape(array $rules): void
    {
        if ($rules === [] || $rules[0]->type !== TieRuleType::TotalPoints) {
            throw InvalidTieBreakRulesException::totalPointsNotFirst();
        }

        if (count($rules) > self::MAX_RULES) {
            throw InvalidTieBreakRulesException::tooMany(self::MAX_RULES);
        }

        $seen = [];

        foreach ($rules as $index => $rule) {
            $position = $index + 1;

            $this->assertRule($rule, $position, count($rules));

            $key = $this->identity($rule);

            if (isset($seen[$key])) {
                throw InvalidTieBreakRulesException::duplicate($position, $rule->type);
            }

            $seen[$key] = true;
        }
    }

    private function assertRule(TieBreakRuleData $rule, int $position, int $last): void
    {
        if ($rule->position !== $position) {
            throw InvalidTieBreakRulesException::positionsNotContiguous();
        }

        if ($position > 1 && $rule->type === TieRuleType::TotalPoints) {
            throw InvalidTieBreakRulesException::totalPointsRepeated($position);
        }

        if (! $this->hasMatchingParameter($rule)) {
            throw InvalidTieBreakRulesException::parameterMismatch($position, $rule->type);
        }

        if ($rule->type === TieRuleType::Manual && $position !== $last) {
            throw InvalidTieBreakRulesException::manualNotLast($position);
        }
    }

    private function hasMatchingParameter(TieBreakRuleData $rule): bool
    {
        return match (true) {
            $rule->type->needsEvent() => $rule->parameterEventId !== null && $rule->parameterCategoryId === null,
            $rule->type->needsCategory() => $rule->parameterCategoryId !== null && $rule->parameterEventId === null,
            default => $rule->parameterEventId === null && $rule->parameterCategoryId === null,
        };
    }

    private function identity(TieBreakRuleData $rule): string
    {
        return $rule->type->value.':'.($rule->parameterEventId ?? '').':'.($rule->parameterCategoryId ?? '');
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    private function assertParametersExist(int $editionId, array $rules): void
    {
        foreach ($rules as $index => $rule) {
            $position = $index + 1;

            if ($rule->parameterEventId !== null && ! $this->options->eventBelongsToEdition($rule->parameterEventId, $editionId)) {
                throw InvalidTieBreakRulesException::unknownEvent($position, $rule->parameterEventId);
            }

            if ($rule->parameterCategoryId !== null && ! $this->options->categoryExists($rule->parameterCategoryId)) {
                throw InvalidTieBreakRulesException::unknownCategory($position, $rule->parameterCategoryId);
            }
        }
    }
}
