<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\VolunteerAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VolunteerAssignment>
 */
final class VolunteerAssignmentFactory extends Factory
{
    /**
     * @var class-string<VolunteerAssignment>
     */
    protected $model = VolunteerAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'user_id' => UserFactory::new()->volunteer(),
            'is_primary' => false,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function forVolunteer(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['user_id' => $userId]);
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => ['is_primary' => true]);
    }
}
