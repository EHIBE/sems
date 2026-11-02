<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Editions\Models\EditionCategoryWeight;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditionCategoryWeight>
 */
final class EditionCategoryWeightFactory extends Factory
{
    /**
     * @var class-string<EditionCategoryWeight>
     */
    protected $model = EditionCategoryWeight::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new()->percentage(),
            'category_id' => CategoryFactory::new(),
            'weight' => '25.00',
        ];
    }

    public function weighing(string $weight): static
    {
        return $this->state(fn (array $attributes): array => ['weight' => $weight]);
    }
}
