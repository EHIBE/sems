<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\Tabulation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tabulation>
 */
final class TabulationFactory extends Factory
{
    /**
     * @var class-string<Tabulation>
     */
    protected $model = Tabulation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => RoundFactory::new(),
            'method' => JudgeMethod::Average,
            'inputs_hash' => hash('sha256', (string) fake()->unique()->numberBetween(1, 1000000)),
            'output' => ['judge_count' => 0, 'denominator' => 1, 'entries' => []],
            'result_version_id' => ResultVersionFactory::new(),
        ];
    }

    public function forRound(int $roundId): static
    {
        return $this->state(fn (array $attributes): array => ['round_id' => $roundId]);
    }

    public function forVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['result_version_id' => $versionId]);
    }

    public function withInputsHash(string $hash): static
    {
        return $this->state(fn (array $attributes): array => ['inputs_hash' => $hash]);
    }
}
