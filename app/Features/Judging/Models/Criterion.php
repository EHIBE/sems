<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\Support\FixedPoint;
use Carbon\CarbonImmutable;
use Database\Factories\CriterionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $judging_setup_id
 * @property string $name
 * @property numeric $weight
 * @property int $sequence
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\CriterionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judging_setup_id', 'name', 'weight', 'sequence'])]
final class Criterion extends Model
{
    /** @use HasFactory<CriterionFactory> */
    use HasFactory;

    protected $table = 'criteria';

    protected static function newFactory(): CriterionFactory
    {
        return CriterionFactory::new();
    }

    public function weightHundredths(): int
    {
        return FixedPoint::fromStored($this->weight, FixedPoint::HUNDREDTHS) ?? 0;
    }

    public function toData(): CriterionData
    {
        return new CriterionData($this->id, $this->name, $this->weightHundredths(), $this->sequence);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judging_setup_id' => 'integer',
            'weight' => 'decimal:2',
            'sequence' => 'integer',
        ];
    }
}
