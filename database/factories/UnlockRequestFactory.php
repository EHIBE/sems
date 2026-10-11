<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Models\UnlockRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnlockRequest>
 */
final class UnlockRequestFactory extends Factory
{
    /**
     * @var class-string<UnlockRequest>
     */
    protected $model = UnlockRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judge_assignment_id' => JudgeAssignmentFactory::new(),
            'round_id' => RoundFactory::new(),
            'requested_by' => UserFactory::new()->ssgOfficer(),
            'reason' => 'The judge locked the round before finishing the last entry.',
            'status' => UnlockRequestStatus::Pending,
            'answered_by' => null,
            'answered_at' => null,
            'answer_reason' => null,
        ];
    }

    public function forAssignment(int $assignmentId): static
    {
        return $this->state(fn (array $attributes): array => ['judge_assignment_id' => $assignmentId]);
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function requestedBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['requested_by' => $userId]);
    }

    public function answered(UnlockRequestStatus $status, int $answeredBy, CarbonImmutable $at, string $reason): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'answered_by' => $answeredBy,
            'answered_at' => $at,
            'answer_reason' => $reason,
        ]);
    }
}
