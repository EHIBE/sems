<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\RoundSide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoundSide>
 */
final class RoundSideFactory extends Factory
{
    /**
     * @var class-string<RoundSide>
     */
    protected $model = RoundSide::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'side' => 1,
            'event_entry_id' => null,
            'source_round_id' => null,
            'source_outcome' => null,
        ];
    }

    public function forRound(int $roundId, int $side): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId, 'side' => $side]);
    }

    public function entry(int $eventEntryId): static
    {
        return $this->state(fn (array $attributes): array => ['event_entry_id' => $eventEntryId, 'source_round_id' => null, 'source_outcome' => null]);
    }

    public function source(int $roundId, SideOutcome $outcome): static
    {
        return $this->state(fn (array $attributes): array => ['event_entry_id' => null, 'source_round_id' => $roundId, 'source_outcome' => $outcome]);
    }
}
