<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Coverage\Models\CoverageAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoverageAssignment>
 */
final class CoverageAssignmentFactory extends Factory
{
    /**
     * @var class-string<CoverageAssignment>
     */
    protected $model = CoverageAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => RoundFactory::new(),
            'publication_staff_id' => PublicationStaffFactory::new(),
        ];
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function forStaff(int $staffId): static
    {
        return $this->state(fn (array $attributes): array => ['publication_staff_id' => $staffId]);
    }
}
