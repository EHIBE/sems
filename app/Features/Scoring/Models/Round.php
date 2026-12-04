<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models;

use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Traits\Forms\RoundFormTrait;
use App\Features\Scoring\Models\Traits\Infolists\RoundInfolistTrait;
use App\Features\Scoring\Models\Traits\Tables\RoundTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property int $sequence
 * @property RoundKind $kind
 * @property RoundFormat $format
 * @property BracketSide|null $bracket
 * @property int|null $bracket_round
 * @property int|null $bracket_position
 * @property bool $is_conditional
 * @property bool $is_tiebreaker
 * @property int|null $weight
 * @property int|null $venue_id
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property numeric|null $day_number
 * @property int|null $official_version_id
 * @property array<array-key, mixed>|null $entry_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, RoundSide> $sides
 * @property-read int|null $sides_count
 *
 * @method static \Database\Factories\RoundFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'name', 'sequence', 'kind', 'entry_order', 'format', 'bracket', 'bracket_round', 'bracket_position', 'is_conditional', 'is_tiebreaker', 'weight', 'venue_id', 'starts_at', 'ends_at', 'day_number'])]
final class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory;

    use RoundFormTrait;
    use RoundInfolistTrait;
    use RoundTableTrait;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'bracket' => null,
        'bracket_round' => null,
        'bracket_position' => null,
        'is_conditional' => false,
        'is_tiebreaker' => false,
    ];

    protected static function newFactory(): RoundFactory
    {
        return RoundFactory::new();
    }

    /**
     * @return HasMany<RoundSide, $this>
     */
    public function sides(): HasMany
    {
        return $this->hasMany(RoundSide::class)->orderBy('side');
    }

    public function toData(): RoundData
    {
        return new RoundData(
            id: $this->id,
            eventId: $this->event_id,
            name: $this->name,
            sequence: $this->sequence,
            kind: $this->kind,
            officialVersionId: $this->official_version_id,
            entryOrder: $this->entryOrder(),
            format: $this->format,
            venueId: $this->venue_id,
            startsAt: $this->starts_at,
            endsAt: $this->ends_at,
            dayNumber: $this->day_number === null ? null : (string) $this->day_number,
            sides: $this->relationLoaded('sides') ? array_values($this->sides->map(fn (RoundSide $side): RoundSideData => $side->toData())->all()) : [],
            bracket: $this->bracket,
            bracketRound: $this->bracket_round,
            bracketPosition: $this->bracket_position,
            isConditional: $this->is_conditional,
            isTiebreaker: $this->is_tiebreaker,
            weight: $this->weight,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        return [
            'event_id' => $this->event_id,
            'name' => $this->name,
            'sequence' => $this->sequence,
            'kind' => $this->kind->value,
            'entry_order' => $this->entryOrder(),
            'format' => $this->format->value,
            'weight' => $this->weight,
            'venue_id' => $this->venue_id,
            'starts_at' => $this->starts_at?->utc()->toIso8601String(),
            'ends_at' => $this->ends_at?->utc()->toIso8601String(),
            'day_number' => $this->day_number === null ? null : (string) $this->day_number,
        ];
    }

    /**
     * @return list<string>
     */
    public function sideChoices(): array
    {
        return array_values($this->sides->map(fn (RoundSide $side): string => $side->toData()->choice())->all());
    }

    /**
     * @return list<int>
     */
    public function entryOrder(): array
    {
        $stored = $this->getAttribute('entry_order');

        if (! is_array($stored)) {
            return [];
        }

        $entryIds = [];

        foreach ($stored as $entryId) {
            if (is_int($entryId)) {
                $entryIds[] = $entryId;
            }
        }

        return $entryIds;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'sequence' => 'integer',
            'kind' => RoundKind::class,
            'official_version_id' => 'integer',
            'entry_order' => 'array',
            'format' => RoundFormat::class,
            'bracket' => BracketSide::class,
            'bracket_round' => 'integer',
            'bracket_position' => 'integer',
            'is_conditional' => 'boolean',
            'is_tiebreaker' => 'boolean',
            'weight' => 'integer',
            'venue_id' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'day_number' => 'decimal:1',
        ];
    }
}
