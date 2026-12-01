<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Models\CurtainSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurtainSchedule>
 */
final class CurtainScheduleFactory extends Factory
{
    /**
     * @var class-string<CurtainSchedule>
     */
    protected $model = CurtainSchedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'hide_after_last_event' => false,
            'hide_at' => null,
            'mode' => CurtainMode::Curtain,
            'headline' => 'Results at the closing programme',
            'message' => null,
            'follow_url' => null,
            'last_hidden_on' => null,
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }
}
