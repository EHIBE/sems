<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\JudgeRoundLock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JudgeRoundLock>
 */
final class JudgeRoundLockFactory extends Factory
{
    /**
     * @var class-string<JudgeRoundLock>
     */
    protected $model = JudgeRoundLock::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judge_assignment_id' => JudgeAssignmentFactory::new(),
            'round_id' => RoundFactory::new(),
            'revision' => 1,
            'locked_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'),
            'unlocked_at' => null,
            'unlocked_by' => null,
            'unlock_reason' => null,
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

    public function atRevision(int $revision): static
    {
        return $this->state(fn (array $attributes): array => ['revision' => $revision]);
    }

    public function lockedAt(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['locked_at' => $at]);
    }

    public function unlocked(CarbonImmutable $at, int $unlockedBy, string $reason): static
    {
        return $this->state(fn (array $attributes): array => [
            'unlocked_at' => $at,
            'unlocked_by' => $unlockedBy,
            'unlock_reason' => $reason,
        ]);
    }
}
