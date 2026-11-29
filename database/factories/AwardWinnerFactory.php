<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deliberation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AwardWinner>
 */
final class AwardWinnerFactory extends Factory
{
    /**
     * @var class-string<AwardWinner>
     */
    protected $model = AwardWinner::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'award_id' => AwardFactory::new(),
            'team_id' => TeamFactory::new(),
            'deliberation_id' => DeliberationFactory::new(),
            'addition_id' => null,
            'winner_names' => ['Juan Dela Cruz'],
            'awarded_on' => '2026-12-18',
            'recorded_by' => UserFactory::new()->tabulator(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(static function (AwardWinner $winner): void {
            if ($winner->isActive()) {
                $winner->active_key = $winner->award_id;
            }
        });
    }

    public function forAward(Award $award, Deliberation $deliberation, int $teamId): static
    {
        return $this->state(fn (array $attributes): array => ['award_id' => $award->id, 'deliberation_id' => $deliberation->id, 'team_id' => $teamId]);
    }
}
