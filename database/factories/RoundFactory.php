<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Round>
 */
final class RoundFactory extends Factory
{
    /**
     * @var class-string<Round>
     */
    protected $model = Round::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Round '.fake()->unique()->numberBetween(1, 60000),
            'sequence' => fake()->unique()->numberBetween(1, 60000),
            'kind' => RoundKind::Informational,
            'official_version_id' => null,
            'entry_order' => null,
            'format' => RoundFormat::Ranked,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function inSequence(int $sequence): static
    {
        return $this->state(fn (array $attributes): array => ['sequence' => $sequence]);
    }

    public function informational(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => RoundKind::Informational]);
    }

    public function judged(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => RoundKind::Judged]);
    }

    public function withEntryOrder(int ...$entryIds): static
    {
        return $this->state(fn (array $attributes): array => ['entry_order' => array_values($entryIds)]);
    }

    public function match(): static
    {
        return $this->state(fn (array $attributes): array => ['format' => RoundFormat::Match]);
    }

    public function inBracket(BracketSide $bracket, int $bracketRound, int $bracketPosition, bool $isConditional = false): static
    {
        return $this->state(fn (array $attributes): array => [
            'format' => RoundFormat::Match,
            'bracket' => $bracket,
            'bracket_round' => $bracketRound,
            'bracket_position' => $bracketPosition,
            'is_conditional' => $isConditional,
        ]);
    }

    public function scheduled(CarbonImmutable $startsAt, ?CarbonImmutable $endsAt = null, ?string $dayNumber = null, ?int $venueId = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'day_number' => $dayNumber,
            'venue_id' => $venueId,
        ]);
    }

    public function withOfficialVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['official_version_id' => $versionId]);
    }
}
