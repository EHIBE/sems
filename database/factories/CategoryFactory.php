<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Directory\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
final class CategoryFactory extends Factory
{
    /**
     * @var class-string<Category>
     */
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'slug' => fn (array $attributes): string => Str::slug(is_string($attributes['name']) ? $attributes['name'] : ''),
            'color_token' => fake()->randomElement(['blue', 'green', 'pink', 'red', 'orange']),
            'sort' => 0,
        ];
    }

    public function sortedAt(int $sort): static
    {
        return $this->state(fn (array $attributes): array => ['sort' => $sort]);
    }
}
