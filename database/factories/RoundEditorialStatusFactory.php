<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Models\RoundEditorialStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoundEditorialStatus>
 */
final class RoundEditorialStatusFactory extends Factory
{
    /**
     * @var class-string<RoundEditorialStatus>
     */
    protected $model = RoundEditorialStatus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => RoundFactory::new(),
            'status' => EditorialStatus::Pending,
            'post_url' => null,
        ];
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function pubmatCreated(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EditorialStatus::PubmatCreated]);
    }

    public function posted(string $url = 'https://example.test/post/1'): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EditorialStatus::Posted, 'post_url' => $url]);
    }
}
