<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Coverage\Enums\StaffRole;
use App\Features\Coverage\Models\PublicationStaff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicationStaff>
 */
final class PublicationStaffFactory extends Factory
{
    /**
     * @var class-string<PublicationStaff>
     */
    protected $model = PublicationStaff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new()->rehearsal(),
            'name' => fake()->unique()->name(),
            'role' => StaffRole::Writer,
            'is_active' => true,
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function writer(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => StaffRole::Writer]);
    }

    public function photojournalist(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => StaffRole::Photojournalist]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
