<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Decision;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Decision>
 */
final class DecisionFactory extends Factory
{
    /**
     * @var class-string<Decision>
     */
    protected $model = Decision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'result_version_id' => ResultVersionFactory::new(),
            'decided_by' => UserFactory::new()->tabulator(),
            'decision' => VerificationDecision::Opened,
            'from_state' => VersionState::Submitted,
            'to_state' => VersionState::UnderReview,
            'reason' => null,
            'created_at' => CarbonImmutable::now(),
        ];
    }

    public function forVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['result_version_id' => $versionId]);
    }

    public function decidedBy(?int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['decided_by' => $userId]);
    }

    public function of(VerificationDecision $decision, ?VersionState $from = null, ?VersionState $to = null, ?string $reason = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'decision' => $decision,
            'from_state' => $from,
            'to_state' => $to,
            'reason' => $reason,
        ]);
    }

    public function rejected(string $reason): static
    {
        return $this->of(VerificationDecision::Rejected, VersionState::UnderReview, VersionState::Rejected, $reason);
    }

    public function photoWaived(string $reason): static
    {
        return $this->of(VerificationDecision::PhotoWaived, VersionState::UnderReview, VersionState::UnderReview, $reason);
    }

    public function note(string $note): static
    {
        return $this->of(VerificationDecision::Note, null, null, $note);
    }

    public function at(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['created_at' => $at]);
    }
}
