<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\PublicRanking\Models\PublishedSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedSnapshot>
 */
final class PublishedSnapshotFactory extends Factory
{
    /**
     * @var class-string<PublishedSnapshot>
     */
    protected $model = PublishedSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => EditionFactory::new(),
            'version' => 1,
            'payload' => self::emptyPayload(1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyPayload(int $version, bool $final = false): array
    {
        return [
            'edition' => ['name' => 'NDDU Intramurals 2026', 'year' => 2026],
            'generated_at' => '2026-12-14T16:05:00+08:00',
            'version' => $version,
            'final' => $final,
            'standings' => [],
            'recent' => [],
            'notes' => [],
        ];
    }

    public function forEdition(int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function versioned(int $version, bool $final = false): static
    {
        return $this->state(fn (array $attributes): array => [
            'version' => $version,
            'payload' => self::emptyPayload($version, $final),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function withPayload(array $payload): static
    {
        return $this->state(fn (array $attributes): array => ['payload' => $payload]);
    }
}
