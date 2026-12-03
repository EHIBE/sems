<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\JudgingSetup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JudgingSetup>
 */
final class JudgingSetupFactory extends Factory
{
    /**
     * @var class-string<JudgingSetup>
     */
    protected $model = JudgingSetup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new()->judged(),
            'method' => JudgeMethod::Unset,
            'scale_min' => null,
            'scale_max' => null,
            'scale_step' => null,
            'score_out_of_weight' => false,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function withMethod(JudgeMethod $method): static
    {
        return $this->state(fn (array $attributes): array => ['method' => $method]);
    }

    public function averaged(): static
    {
        return $this->withMethod(JudgeMethod::Average);
    }

    public function withScale(string $min, string $max, string $step): static
    {
        return $this->state(fn (array $attributes): array => ['scale_min' => $min, 'scale_max' => $max, 'scale_step' => $step]);
    }

    public function zeroToTenInHalves(): static
    {
        return $this->withScale('0.000', '10.000', '0.500');
    }

    public function scoredOutOfWeight(): static
    {
        return $this->state(fn (array $attributes): array => ['score_out_of_weight' => true]);
    }
}
