<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\EventSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSession>
 */
final class EventSessionFactory extends Factory
{
    /**
     * @var class-string<EventSession>
     */
    protected $model = EventSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'venue_id' => null,
            'starts_at' => CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'),
            'ends_at' => null,
            'label' => null,
            'day_number' => null,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function atVenue(int $venueId): static
    {
        return $this->state(fn (array $attributes): array => ['venue_id' => $venueId]);
    }

    public function startingAt(string|CarbonImmutable $startsAt, string|CarbonImmutable|null $endsAt = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => is_string($startsAt) ? CarbonImmutable::parse($startsAt, 'UTC') : $startsAt,
            'ends_at' => is_string($endsAt) ? CarbonImmutable::parse($endsAt, 'UTC') : $endsAt,
        ]);
    }

    public function labelled(string $label, ?string $dayNumber = null): static
    {
        return $this->state(fn (array $attributes): array => ['label' => $label, 'day_number' => $dayNumber]);
    }
}
