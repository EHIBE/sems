<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\JudgeScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JudgeScore>
 */
final class JudgeScoreFactory extends Factory
{
    /**
     * @var class-string<JudgeScore>
     */
    protected $model = JudgeScore::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judge_assignment_id' => JudgeAssignmentFactory::new(),
            'round_id' => RoundFactory::new(),
            'event_entry_id' => EventEntryFactory::new(),
            'criterion_id' => CriterionFactory::new(),
            'revision' => 1,
            'value' => '8.000',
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

    public function forEntry(int $eventEntryId): static
    {
        return $this->state(fn (array $attributes): array => ['event_entry_id' => $eventEntryId]);
    }

    public function forCriterion(int $criterionId): static
    {
        return $this->state(fn (array $attributes): array => ['criterion_id' => $criterionId]);
    }

    public function atRevision(int $revision): static
    {
        return $this->state(fn (array $attributes): array => ['revision' => $revision]);
    }

    public function valued(string $value): static
    {
        return $this->state(fn (array $attributes): array => ['value' => $value]);
    }
}
