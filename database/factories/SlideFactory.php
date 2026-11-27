<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Slide;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Slide>
 */
final class SlideFactory extends Factory
{
    /**
     * @var class-string<Slide>
     */
    protected $model = Slide::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => SlideKind::Image,
            'image_path' => 'slides/'.Str::random(40).'.png',
            'image_alt' => 'Sponsor advertisement',
            'duration_seconds' => null,
            'position' => fn (): int => (int) Slide::query()->max('position') + 1,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
