<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Deliberation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deliberation>
 */
final class DeliberationFactory extends Factory
{
    /**
     * @var class-string<Deliberation>
     */
    protected $model = Deliberation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'status' => DeliberationStatus::InDeliberation,
            'started_at' => CarbonImmutable::parse('2026-03-28 01:00:00'),
            'started_by' => UserFactory::new()->tabulator(),
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function finalized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliberationStatus::Finalized,
            'finalized_at' => CarbonImmutable::parse('2026-03-28 03:00:00'),
            'finalized_by' => $attributes['started_by'],
            'finalize_note' => 'Every deduction was read aloud and agreed by COA.',
        ]);
    }
}
