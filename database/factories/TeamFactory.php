<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Directory\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Team>
 */
final class TeamFactory extends Factory
{
    /**
     * @var class-string<Team>
     */
    protected $model = Team::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->lexify('????')),
            'name' => fake()->unique()->company(),
            'squad_name' => fake()->unique()->words(2, true),
            'color_fill' => fake()->hexColor(),
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ];
    }

    public function withOutline(string $color = '#6B7280'): static
    {
        return $this->state(fn (array $attributes): array => ['color_outline' => $color]);
    }
}
