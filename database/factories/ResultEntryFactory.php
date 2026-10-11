<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Models\ResultEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResultEntry>
 */
final class ResultEntryFactory extends Factory
{
    /**
     * @var class-string<ResultEntry>
     */
    protected $model = ResultEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'result_version_id' => ResultVersionFactory::new(),
            'event_entry_id' => EventEntryFactory::new(),
            'status' => EntryStatus::Competing,
            'rank' => 1,
            'raw_score' => null,
        ];
    }

    public function forVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['result_version_id' => $versionId]);
    }

    public function forEventEntry(int $eventEntryId): static
    {
        return $this->state(fn (array $attributes): array => ['event_entry_id' => $eventEntryId]);
    }

    public function ranked(int $rank): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EntryStatus::Competing, 'rank' => $rank]);
    }

    public function withStatus(EntryStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'rank' => $status->isCompeting() ? 1 : null,
        ]);
    }

    public function scored(string $rawScore): static
    {
        return $this->state(fn (array $attributes): array => ['raw_score' => $rawScore]);
    }
}
