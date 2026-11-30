<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Event>
 */
final class EventFactory extends Factory
{
    /**
     * @var class-string<Event>
     */
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => fn (): int => DB::table('editions')->insertGetId([
                'name' => 'Rehearsal '.fake()->unique()->numerify('####'),
                'year' => 2026,
                'starts_on' => '2026-12-14',
                'ends_on' => '2026-12-18',
                'status' => 'draft',
                'kind' => 'rehearsal',
                'release_delay_minutes' => 120,
            ]),
            'category_id' => CategoryFactory::new(),
            'name' => fake()->unique()->words(3, true),
            'scoring_format' => ScoringFormat::RankPoints,
            'is_scored' => true,
            'is_judged' => false,
            'tie_policy' => TiePolicy::Average,
            'forfeit_policy' => ForfeitPolicy::CloseGap,
            'round_rule' => RoundRule::None,
            'release_delay_override' => null,
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function inCategory(int $categoryId): static
    {
        return $this->state(fn (array $attributes): array => ['category_id' => $categoryId]);
    }

    public function unscored(): static
    {
        return $this->state(fn (array $attributes): array => ['is_scored' => false]);
    }

    public function judged(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_judged' => true,
            'scoring_format' => ScoringFormat::Rubric,
        ]);
    }

    public function pageant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_pageant' => true,
            'scoring_format' => ScoringFormat::Rubric,
        ]);
    }

    public function segmentOf(Event $pageant, string $weight): static
    {
        return $this->state(fn (array $attributes): array => [
            'edition_id' => $pageant->edition_id,
            'category_id' => $pageant->category_id,
            'parent_event_id' => $pageant->id,
            'segment_weight' => $weight,
            'is_judged' => true,
            'scoring_format' => ScoringFormat::Rubric,
        ]);
    }

    public function closedToPublic(): static
    {
        return $this->state(fn (array $attributes): array => ['is_open_to_public' => false]);
    }

    public function withoutPublicRelease(): static
    {
        return $this->state(fn (array $attributes): array => ['releases_results' => false]);
    }

    public function withScoringFormat(ScoringFormat $format): static
    {
        return $this->state(fn (array $attributes): array => ['scoring_format' => $format]);
    }

    public function withReleaseDelay(int $minutes): static
    {
        return $this->state(fn (array $attributes): array => ['release_delay_override' => $minutes]);
    }

    public function withOfficialVersion(int $versionId): static
    {
        return $this->afterCreating(function (Event $event) use ($versionId): void {
            $event->forceFill(['official_version_id' => $versionId])->save();
        });
    }

    public function locked(?CarbonImmutable $at = null): static
    {
        return $this->afterCreating(function (Event $event) use ($at): void {
            $event->forceFill(['locked_at' => $at ?? CarbonImmutable::now()])->save();
        });
    }
}
