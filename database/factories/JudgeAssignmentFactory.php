<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Models\JudgeAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<JudgeAssignment>
 */
final class JudgeAssignmentFactory extends Factory
{
    public const string DEFAULT_PIN = '482913';

    /**
     * @var class-string<JudgeAssignment>
     */
    protected $model = JudgeAssignment::class;

    protected static ?string $defaultHash = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judging_setup_id' => JudgingSetupFactory::new(),
            'judge_id' => JudgeFactory::new(),
            'pin_hash' => self::$defaultHash ??= Hash::make(self::DEFAULT_PIN),
            'pin_issued_at' => CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC'),
            'removed_at' => null,
        ];
    }

    public function forSetup(int $setupId): static
    {
        return $this->state(fn (array $attributes): array => ['judging_setup_id' => $setupId]);
    }

    public function forJudge(int $judgeId): static
    {
        return $this->state(fn (array $attributes): array => ['judge_id' => $judgeId]);
    }

    public function withPin(string $pin): static
    {
        return $this->state(fn (array $attributes): array => ['pin_hash' => Hash::make($pin)]);
    }

    public function removedAt(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['removed_at' => $at]);
    }
}
