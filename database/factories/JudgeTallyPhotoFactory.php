<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\JudgeTallyPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JudgeTallyPhoto>
 */
final class JudgeTallyPhotoFactory extends Factory
{
    /**
     * @var class-string<JudgeTallyPhoto>
     */
    protected $model = JudgeTallyPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lexify('????????????????');

        return [
            'judge_assignment_id' => JudgeAssignmentFactory::new(),
            'round_id' => RoundFactory::new(),
            'revision' => 1,
            'entered_by' => UserFactory::new()->tabulator(),
            'disk' => 'local',
            'path' => 'judging/tally/'.$name.'.jpg',
            'mime' => 'image/jpeg',
            'size' => 1024,
            'sha256' => hash('sha256', $name),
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

    public function enteredBy(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['entered_by' => $userId]);
    }
}
