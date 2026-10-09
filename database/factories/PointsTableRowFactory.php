<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\PointsTableRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointsTableRow>
 */
final class PointsTableRowFactory extends Factory
{
    /**
     * @var class-string<PointsTableRow>
     */
    protected $model = PointsTableRow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'rank' => 1,
            'points' => '10.0',
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function ranked(int $rank, string $points): static
    {
        return $this->state(fn (array $attributes): array => ['rank' => $rank, 'points' => $points]);
    }
}
