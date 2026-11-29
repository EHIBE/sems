<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\Event;
use App\Features\Standings\Models\Award;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Award>
 */
final class AwardFactory extends Factory
{
    /**
     * @var class-string<Award>
     */
    protected $model = Award::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'event_id' => fn (array $attributes): int => EventFactory::new()->createOne(['edition_id' => $attributes['edition_id']])->id,
            'title' => 'Best Debater',
            'points_tenths' => 750,
            'archived_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(static function (Award $award): void {
            if (! $award->isArchived()) {
                $award->active_key = Award::activeKey($award->event_id, $award->title);
            }
        });
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $event->edition_id, 'event_id' => $event->id]);
    }

    public function tenths(int $pointsTenths): static
    {
        return $this->state(fn (array $attributes): array => ['points_tenths' => $pointsTenths]);
    }

    public function titled(string $title): static
    {
        return $this->state(fn (array $attributes): array => ['title' => $title]);
    }
}
