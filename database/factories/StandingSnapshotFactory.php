<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StandingSnapshot>
 */
final class StandingSnapshotFactory extends Factory
{
    /**
     * @var class-string<StandingSnapshot>
     */
    protected $model = StandingSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'view' => StandingView::Official,
            'computed_at' => CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC'),
            'rows' => ['schema_version' => 1, 'rows' => [], 'events' => []],
            'inputs_hash' => fake()->unique()->sha256(),
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function forView(StandingView $view): static
    {
        return $this->state(fn (array $attributes): array => ['view' => $view]);
    }

    public function computedAt(CarbonImmutable $computedAt): static
    {
        return $this->state(fn (array $attributes): array => ['computed_at' => $computedAt]);
    }

    public function withHash(string $inputsHash): static
    {
        return $this->state(fn (array $attributes): array => ['inputs_hash' => $inputsHash]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function withPayload(array $payload): static
    {
        return $this->state(fn (array $attributes): array => ['rows' => $payload]);
    }
}
