<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Models\ForfeitReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ForfeitReport>
 */
final class ForfeitReportFactory extends Factory
{
    /**
     * @var class-string<ForfeitReport>
     */
    protected $model = ForfeitReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'event_entry_id' => EventEntryFactory::new(),
            'reported_by' => UserFactory::new()->volunteer(),
            'reason' => fake()->sentence(),
            'status' => ForfeitReportStatus::Reported,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function forEventEntry(int $eventEntryId): static
    {
        return $this->state(fn (array $attributes): array => ['event_entry_id' => $eventEntryId]);
    }

    public function reportedBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['reported_by' => $userId]);
    }

    public function withReason(string $reason): static
    {
        return $this->state(fn (array $attributes): array => ['reason' => $reason]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ForfeitReportStatus::Confirmed]);
    }

    public function dismissed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ForfeitReportStatus::Dismissed]);
    }
}
