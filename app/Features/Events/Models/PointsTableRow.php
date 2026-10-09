<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use App\Features\Events\Support\PointsFormat;
use Carbon\CarbonImmutable;
use Database\Factories\PointsTableRowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $event_id
 * @property int $rank
 * @property numeric $points
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event|null $event
 *
 * @method static \Database\Factories\PointsTableRowFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'rank', 'points'])]
final class PointsTableRow extends Model
{
    /** @use HasFactory<PointsTableRowFactory> */
    use HasFactory;

    protected $table = 'points_table_rows';

    protected static function newFactory(): PointsTableRowFactory
    {
        return PointsTableRowFactory::new();
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function tenths(): int
    {
        return PointsFormat::fromDecimal((string) $this->points);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'rank' => 'integer',
            'points' => 'decimal:1',
        ];
    }
}
