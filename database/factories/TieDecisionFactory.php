<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Models\TieDecision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TieDecision>
 */
final class TieDecisionFactory extends Factory
{
    /**
     * @var class-string<TieDecision>
     */
    protected $model = TieDecision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'department_ids' => [1, 2],
            'decided_order' => [2, 1],
            'decided_by' => UserFactory::new()->tabulator(),
            'reason' => 'The score sheets show the second department ahead.',
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    /**
     * @param  array<int, int>  $departmentIds
     * @param  array<int, int>  $decidedOrder
     */
    public function covering(array $departmentIds, array $decidedOrder): static
    {
        return $this->state(fn (array $attributes): array => [
            'department_ids' => $departmentIds,
            'decided_order' => $decidedOrder,
        ]);
    }

    public function decidedBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['decided_by' => $userId]);
    }

    public function withReason(string $reason): static
    {
        return $this->state(fn (array $attributes): array => ['reason' => $reason]);
    }
}
