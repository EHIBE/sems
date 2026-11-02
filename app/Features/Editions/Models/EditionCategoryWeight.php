<?php

declare(strict_types=1);

namespace App\Features\Editions\Models;

use App\Features\Editions\Support\WeightFormat;
use Carbon\CarbonImmutable;
use Database\Factories\EditionCategoryWeightFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $category_id
 * @property numeric $weight
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Edition $edition
 *
 * @method static \Database\Factories\EditionCategoryWeightFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'category_id', 'weight'])]
final class EditionCategoryWeight extends Model
{
    /** @use HasFactory<EditionCategoryWeightFactory> */
    use HasFactory;

    protected static function newFactory(): EditionCategoryWeightFactory
    {
        return EditionCategoryWeightFactory::new();
    }

    /**
     * @return BelongsTo<Edition, $this>
     */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    public function hundredths(): int
    {
        return WeightFormat::fromDecimal((string) $this->weight);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'category_id' => 'integer',
            'weight' => 'decimal:2',
        ];
    }
}
