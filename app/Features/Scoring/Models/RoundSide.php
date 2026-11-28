<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models;

use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\SideOutcome;
use Carbon\CarbonImmutable;
use Database\Factories\RoundSideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $round_id
 * @property int $side
 * @property int|null $event_entry_id
 * @property int|null $source_round_id
 * @property SideOutcome|null $source_outcome
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Round $round
 *
 * @method static \Database\Factories\RoundSideFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['round_id', 'side', 'event_entry_id', 'source_round_id', 'source_outcome'])]
final class RoundSide extends Model
{
    /** @use HasFactory<RoundSideFactory> */
    use HasFactory;

    protected $table = 'round_sides';

    protected static function newFactory(): RoundSideFactory
    {
        return RoundSideFactory::new();
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function toData(): RoundSideData
    {
        return new RoundSideData(
            side: $this->side,
            eventEntryId: $this->event_entry_id,
            sourceRoundId: $this->source_round_id,
            sourceOutcome: $this->source_outcome,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_id' => 'integer',
            'side' => 'integer',
            'event_entry_id' => 'integer',
            'source_round_id' => 'integer',
            'source_outcome' => SideOutcome::class,
        ];
    }
}
