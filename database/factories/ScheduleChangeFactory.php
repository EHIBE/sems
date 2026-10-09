<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\ScheduleChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleChange>
 */
final class ScheduleChangeFactory extends Factory
{
    /**
     * @var class-string<ScheduleChange>
     */
    protected $model = ScheduleChange::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_session_id' => EventSessionFactory::new(),
            'changed_by' => UserFactory::new()->ssgOfficer(),
            'before' => ['venue_id' => null, 'starts_at' => '2026-12-14T02:00:00+00:00', 'ends_at' => null],
            'after' => ['venue_id' => null, 'starts_at' => '2026-12-14T03:00:00+00:00', 'ends_at' => null],
        ];
    }

    public function forSession(int $sessionId): static
    {
        return $this->state(fn (array $attributes): array => ['event_session_id' => $sessionId]);
    }

    public function changedBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['changed_by' => $userId]);
    }
}
