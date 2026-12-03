<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deduction>
 */
final class DeductionFactory extends Factory
{
    /**
     * @var class-string<Deduction>
     */
    protected $model = Deduction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'deliberation_id' => DeliberationFactory::new(),
            'event_id' => EventFactory::new(),
            'team_id' => TeamFactory::new(),
            'points_tenths' => 300,
            'reason' => 'No formal shoes during the debate.',
            'recorded_by' => UserFactory::new()->tabulator(),
        ];
    }

    public function in(Deliberation $deliberation, ?int $eventId, int $teamId, ?int $categoryId = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'edition_id' => $deliberation->edition_id,
            'deliberation_id' => $deliberation->id,
            'event_id' => $eventId,
            'category_id' => $categoryId,
            'team_id' => $teamId,
            'recorded_by' => $deliberation->started_by,
        ]);
    }

    public function tenths(int $pointsTenths): static
    {
        return $this->state(fn (array $attributes): array => ['points_tenths' => $pointsTenths]);
    }
}
