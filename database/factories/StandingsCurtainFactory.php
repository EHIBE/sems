<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Models\StandingsCurtain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StandingsCurtain>
 */
final class StandingsCurtainFactory extends Factory
{
    /**
     * @var class-string<StandingsCurtain>
     */
    protected $model = StandingsCurtain::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'mode' => CurtainMode::Curtain,
            'headline' => 'Standings are hidden for the final reveal',
            'message' => null,
            'reveal_at' => null,
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function anonymous(): static
    {
        return $this->state(fn (array $attributes): array => ['mode' => CurtainMode::Anonymous]);
    }
}
