<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Models\Edition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Edition>
 */
final class EditionFactory extends Factory
{
    /**
     * @var class-string<Edition>
     */
    protected $model = Edition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Intramurals '.fake()->unique()->numberBetween(1000, 9999),
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'status' => EditionStatus::Draft,
            'kind' => EditionKind::Real,
            'release_delay_minutes' => Edition::DEFAULT_RELEASE_DELAY_MINUTES,
            'overall_scoring_method' => OverallScoringMethod::Accumulated,
        ];
    }

    public function real(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => EditionKind::Real]);
    }

    public function rehearsal(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => EditionKind::Rehearsal]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EditionStatus::Draft]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EditionStatus::Active]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EditionStatus::Closed]);
    }

    public function withReleaseDelay(int $minutes): static
    {
        return $this->state(fn (array $attributes): array => ['release_delay_minutes' => $minutes]);
    }

    public function percentage(): static
    {
        return $this->state(fn (array $attributes): array => ['overall_scoring_method' => OverallScoringMethod::Percentage]);
    }
}
