<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\Traits\Forms\JudgingSetupFormTrait;
use App\Features\Judging\Models\Traits\Tables\JudgingSetupTableTrait;
use App\Features\Judging\Support\FixedPoint;
use Carbon\CarbonImmutable;
use Database\Factories\JudgingSetupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property JudgeMethod $method
 * @property numeric|null $scale_min
 * @property numeric|null $scale_max
 * @property numeric|null $scale_step
 * @property bool $score_out_of_weight
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, JudgeAssignment> $assignments
 * @property-read int|null $assignments_count
 * @property-read Collection<int, Criterion> $criteria
 * @property-read int|null $criteria_count
 *
 * @method static \Database\Factories\JudgingSetupFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'method', 'scale_min', 'scale_max', 'scale_step', 'score_out_of_weight'])]
final class JudgingSetup extends Model
{
    /** @use HasFactory<JudgingSetupFactory> */
    use HasFactory;

    use JudgingSetupFormTrait;
    use JudgingSetupTableTrait;

    protected static function newFactory(): JudgingSetupFactory
    {
        return JudgingSetupFactory::new();
    }

    public function scale(): ?ScaleData
    {
        $min = FixedPoint::fromStored($this->scale_min, FixedPoint::THOUSANDTHS);
        $max = FixedPoint::fromStored($this->scale_max, FixedPoint::THOUSANDTHS);
        $step = FixedPoint::fromStored($this->scale_step, FixedPoint::THOUSANDTHS);

        if ($min === null || $max === null || $step === null || $step < 1) {
            return null;
        }

        return new ScaleData($min, $max, $step, $this->score_out_of_weight);
    }

    public function toData(): JudgingSetupData
    {
        return new JudgingSetupData(
            id: $this->id,
            eventId: $this->event_id,
            method: $this->method,
            scale: $this->scale(),
            criteria: array_values($this->criteria->map(static fn (Criterion $criterion): CriterionData => $criterion->toData())->all()),
        );
    }

    /**
     * @return HasMany<Criterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(Criterion::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<JudgeAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(JudgeAssignment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'method' => JudgeMethod::class,
            'scale_min' => 'decimal:3',
            'scale_max' => 'decimal:3',
            'scale_step' => 'decimal:3',
            'score_out_of_weight' => 'boolean',
        ];
    }
}
