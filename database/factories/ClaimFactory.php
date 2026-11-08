<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Verification\Models\Claim;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
final class ClaimFactory extends Factory
{
    private const int DEFAULT_CLAIM_MINUTES = 10;

    /**
     * @var class-string<Claim>
     */
    protected $model = Claim::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $claimedAt = CarbonImmutable::now();

        return [
            'result_version_id' => ResultVersionFactory::new()->underReview(),
            'claimed_by' => UserFactory::new()->tabulator(),
            'claimed_at' => $claimedAt,
            'expires_at' => $claimedAt->addMinutes(self::DEFAULT_CLAIM_MINUTES),
        ];
    }

    public function forVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['result_version_id' => $versionId]);
    }

    public function heldBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['claimed_by' => $userId]);
    }

    public function claimedAt(CarbonImmutable $at, int $minutes = self::DEFAULT_CLAIM_MINUTES): static
    {
        return $this->state(fn (array $attributes): array => [
            'claimed_at' => $at,
            'expires_at' => $at->addMinutes($minutes),
        ]);
    }

    public function expiringAt(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['expires_at' => $at]);
    }
}
