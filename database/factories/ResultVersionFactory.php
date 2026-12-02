<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<ResultVersion>
 */
final class ResultVersionFactory extends Factory
{
    private const int DEFAULT_RELEASE_DELAY_MINUTES = 120;

    /**
     * @var class-string<ResultVersion>
     */
    protected $model = ResultVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'round_id' => null,
            'version_number' => 1,
            'state' => VersionState::Submitted,
            'corrected' => false,
            'client_uuid' => fake()->uuid(),
            'created_by' => UserFactory::new()->volunteer(),
            'remarks' => null,
            'client_created_at' => null,
            'photos_expected' => 0,
            'reopened_from_id' => null,
            'submitted_at' => CarbonImmutable::now(),
            'approved_at' => null,
            'release_at' => null,
            'published_at' => null,
            'locked_at' => null,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function numbered(int $versionNumber): static
    {
        return $this->state(fn (array $attributes): array => ['version_number' => $versionNumber]);
    }

    public function byUser(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['created_by' => $userId]);
    }

    public function bySystem(): static
    {
        return $this->state(fn (array $attributes): array => ['created_by' => null, 'client_uuid' => null]);
    }

    public function withClientUuid(?string $clientUuid): static
    {
        return $this->state(fn (array $attributes): array => ['client_uuid' => $clientUuid]);
    }

    public function withRemarks(string $remarks): static
    {
        return $this->state(fn (array $attributes): array => ['remarks' => $remarks]);
    }

    public function withPhotosExpected(int $photos): static
    {
        return $this->state(fn (array $attributes): array => ['photos_expected' => $photos]);
    }

    public function submittedAt(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['submitted_at' => $at]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::Draft, 'submitted_at' => null]);
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::Submitted]);
    }

    public function underReview(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::UnderReview]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::Rejected]);
    }

    public function approved(?CarbonImmutable $approvedAt = null, ?CarbonImmutable $releaseAt = null): static
    {
        return $this->state(function (array $attributes) use ($approvedAt, $releaseAt): array {
            $approved = $approvedAt ?? CarbonImmutable::now();

            return [
                'state' => VersionState::Approved,
                'approved_at' => $approved,
                'release_at' => $releaseAt ?? $approved->addMinutes(self::DEFAULT_RELEASE_DELAY_MINUTES),
            ];
        });
    }

    public function locked(?CarbonImmutable $lockedAt = null): static
    {
        return $this->state(function (array $attributes) use ($lockedAt): array {
            $approved = $attributes['approved_at'] instanceof CarbonImmutable ? $attributes['approved_at'] : CarbonImmutable::now();

            return [
                'state' => VersionState::Locked,
                'approved_at' => $approved,
                'release_at' => $attributes['release_at'] instanceof CarbonImmutable ? $attributes['release_at'] : $approved->addMinutes(self::DEFAULT_RELEASE_DELAY_MINUTES),
                'locked_at' => $lockedAt ?? CarbonImmutable::now(),
            ];
        });
    }

    public function reopened(?int $fromVersionId = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'state' => VersionState::Reopened,
            'reopened_from_id' => $fromVersionId,
            'client_uuid' => null,
        ]);
    }

    public function superseded(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::Superseded]);
    }

    public function discarded(): static
    {
        return $this->state(fn (array $attributes): array => ['state' => VersionState::Discarded]);
    }

    public function corrected(): static
    {
        return $this->state(fn (array $attributes): array => ['corrected' => true]);
    }

    public function releasingAt(CarbonImmutable $releaseAt): static
    {
        return $this->state(fn (array $attributes): array => ['release_at' => $releaseAt]);
    }

    public function published(?CarbonImmutable $publishedAt = null): static
    {
        return $this->state(fn (array $attributes): array => ['published_at' => $publishedAt ?? CarbonImmutable::now()]);
    }

    /**
     * @param  array<int, array{event_entry_id: int, status?: EntryStatus, rank?: int|null, raw_score?: string|null, period_scores?: list<int>}>  $entries
     */
    public function withEntries(array $entries): static
    {
        return $this->afterCreating(function (ResultVersion $version) use ($entries): void {
            $rows = [];

            foreach ($entries as $entry) {
                $status = $entry['status'] ?? EntryStatus::Competing;

                $rows[] = [
                    'result_version_id' => $version->id,
                    'event_entry_id' => $entry['event_entry_id'],
                    'status' => $status->value,
                    'rank' => array_key_exists('rank', $entry) ? $entry['rank'] : ($status->isCompeting() ? 1 : null),
                    'raw_score' => $entry['raw_score'] ?? null,
                    'period_scores' => isset($entry['period_scores']) ? json_encode($entry['period_scores'], JSON_THROW_ON_ERROR) : null,
                    'created_at' => CarbonImmutable::now(),
                ];
            }

            DB::table('result_entries')->insert($rows);
        });
    }

    public function withRankedEntries(int ...$entryIds): static
    {
        $entries = [];

        foreach (array_values($entryIds) as $position => $entryId) {
            $entries[] = ['event_entry_id' => $entryId, 'rank' => $position + 1];
        }

        return $this->withEntries($entries);
    }
}
