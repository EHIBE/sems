<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\Judge;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Judge>
 */
final class JudgeFactory extends Factory
{
    /**
     * @var class-string<Judge>
     */
    protected $model = Judge::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'handle' => 'HYS-J'.fake()->unique()->numerify('####'),
            'affiliation' => null,
            'failed_attempts' => 0,
            'locked_until' => null,
        ];
    }

    public function withHandle(string $handle): static
    {
        return $this->state(fn (array $attributes): array => ['handle' => $handle]);
    }

    public function named(string $name): static
    {
        return $this->state(fn (array $attributes): array => ['name' => $name]);
    }

    public function affiliatedWith(string $affiliation): static
    {
        return $this->state(fn (array $attributes): array => ['affiliation' => $affiliation]);
    }

    public function withFailedAttempts(int $attempts): static
    {
        return $this->state(fn (array $attributes): array => ['failed_attempts' => $attempts]);
    }

    public function lockedOutUntil(CarbonImmutable $until): static
    {
        return $this->state(fn (array $attributes): array => ['failed_attempts' => 5, 'locked_until' => $until]);
    }
}
