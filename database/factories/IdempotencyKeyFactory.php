<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Submissions\Models\IdempotencyKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdempotencyKey>
 */
final class IdempotencyKeyFactory extends Factory
{
    private const int RETENTION_DAYS = 7;

    /**
     * @var class-string<IdempotencyKey>
     */
    protected $model = IdempotencyKey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->uuid(),
            'actor_id' => UserFactory::new()->volunteer(),
            'route' => 'api.volunteer.results.store',
            'request_hash' => hash('sha256', fake()->unique()->sha1()),
            'response_status' => 201,
            'response_body' => [],
            'expires_at' => CarbonImmutable::now()->addDays(self::RETENTION_DAYS),
        ];
    }

    public function forActor(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['actor_id' => $userId]);
    }

    public function withKey(string $key): static
    {
        return $this->state(fn (array $attributes): array => ['key' => $key]);
    }

    public function expiredAt(CarbonImmutable $expiresAt): static
    {
        return $this->state(fn (array $attributes): array => ['expires_at' => $expiresAt]);
    }
}
