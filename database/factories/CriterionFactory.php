<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\Criterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Criterion>
 */
final class CriterionFactory extends Factory
{
    /**
     * @var class-string<Criterion>
     */
    protected $model = Criterion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judging_setup_id' => JudgingSetupFactory::new(),
            'name' => 'Criterion '.fake()->unique()->numberBetween(1, 60000),
            'weight' => '100.00',
            'sequence' => fake()->unique()->numberBetween(1, 60000),
        ];
    }

    public function forSetup(int $setupId): static
    {
        return $this->state(fn (array $attributes): array => ['judging_setup_id' => $setupId]);
    }

    public function named(string $name): static
    {
        return $this->state(fn (array $attributes): array => ['name' => $name]);
    }

    public function weighted(string $weight): static
    {
        return $this->state(fn (array $attributes): array => ['weight' => $weight]);
    }

    public function inSequence(int $sequence): static
    {
        return $this->state(fn (array $attributes): array => ['sequence' => $sequence]);
    }
}
