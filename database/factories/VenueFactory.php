<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Directory\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Venue>
 */
final class VenueFactory extends Factory
{
    /**
     * @var class-string<Venue>
     */
    protected $model = Venue::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'notes' => null,
        ];
    }

    public function withNotes(string $notes = 'Bring a printed schedule.'): static
    {
        return $this->state(fn (array $attributes): array => ['notes' => $notes]);
    }
}
