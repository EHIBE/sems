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
            'team_ids' => [1, 2],
            'decided_order' => [2, 1],
            'decided_by' => UserFactory::new()->tabulator(),
            'reason' => 'The score sheets show the second team ahead.',
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    /**
     * @param  array<int, int>  $teamIds
     * @param  array<int, int>  $decidedOrder
     */
    public function covering(array $teamIds, array $decidedOrder): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_ids' => $teamIds,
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
