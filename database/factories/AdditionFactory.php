<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Models\Addition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Addition>
 */
final class AdditionFactory extends Factory
{
    /**
     * @var class-string<Addition>
     */
    protected $model = Addition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'team_id' => TeamFactory::new(),
            'event_id' => null,
            'points_tenths' => 750,
            'title' => 'Best Debater',
            'awarded_on' => '2026-12-13',
            'place' => null,
            'note' => null,
            'recorded_by' => UserFactory::new()->tabulator(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(static function (Addition $addition): void {
            if ($addition->isActive()) {
                $addition->active_key = Addition::activeKey($addition->edition_id, $addition->team_id, $addition->awarded_on->toDateString(), $addition->title);
            }
        });
    }

    public function forTeam(int $editionId, int $teamId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId, 'team_id' => $teamId]);
    }

    public function tenths(int $pointsTenths): static
    {
        return $this->state(fn (array $attributes): array => ['points_tenths' => $pointsTenths]);
    }

    public function on(string $awardedOn): static
    {
        return $this->state(fn (array $attributes): array => ['awarded_on' => $awardedOn]);
    }
}
