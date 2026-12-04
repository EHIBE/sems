<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\ReportDirection;
use App\Features\Standings\Models\DeductionReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeductionReport>
 */
final class DeductionReportFactory extends Factory
{
    /**
     * @var class-string<DeductionReport>
     */
    protected $model = DeductionReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'event_id' => fn (array $attributes): int => EventFactory::new()->createOne(['edition_id' => $attributes['edition_id']])->id,
            'team_id' => TeamFactory::new(),
            'round_id' => null,
            'points_tenths' => 50,
            'guideline_article' => 'Art. IV, Sec. 2',
            'note' => 'The team practised in the gym after the 9:00 PM curfew.',
            'occurred_at' => CarbonImmutable::parse('2026-11-20 13:30:00'),
            'status' => DeductionReportStatus::Pending,
            'filed_by' => UserFactory::new()->organizer(),
        ];
    }

    public function forTeam(int $editionId, int $eventId, int $teamId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId, 'event_id' => $eventId, 'team_id' => $teamId]);
    }

    public function forCategory(int $editionId, int $categoryId, int $teamId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId, 'event_id' => null, 'category_id' => $categoryId, 'team_id' => $teamId, 'round_id' => null]);
    }

    public function addition(?int $eventId = null): static
    {
        return $this->state(fn (array $attributes): array => ['direction' => ReportDirection::Addition, 'event_id' => $eventId, 'category_id' => null, 'round_id' => null, 'guideline_article' => 'War on Waste']);
    }

    public function tenths(int $pointsTenths): static
    {
        return $this->state(fn (array $attributes): array => ['points_tenths' => $pointsTenths]);
    }

    public function status(DeductionReportStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }
}
