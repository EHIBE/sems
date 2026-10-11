<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Models\TieBreakRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TieBreakRule>
 */
final class TieBreakRuleFactory extends Factory
{
    /**
     * @var class-string<TieBreakRule>
     */
    protected $model = TieBreakRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'position' => 1,
            'rule_type' => TieRuleType::TotalPoints,
            'param_event_id' => null,
            'param_category_id' => null,
        ];
    }

    public function atPosition(int $position): static
    {
        return $this->state(fn (array $attributes): array => ['position' => $position]);
    }

    public function ofType(TieRuleType $type): static
    {
        return $this->state(fn (array $attributes): array => [
            'rule_type' => $type,
            'param_event_id' => null,
            'param_category_id' => null,
        ]);
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => [
            'rule_type' => TieRuleType::EventRank,
            'param_event_id' => $eventId,
            'param_category_id' => null,
        ]);
    }

    public function forCategory(int $categoryId): static
    {
        return $this->state(fn (array $attributes): array => [
            'rule_type' => TieRuleType::CategoryPoints,
            'param_event_id' => null,
            'param_category_id' => $categoryId,
        ]);
    }
}
