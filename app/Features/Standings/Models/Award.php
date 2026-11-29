<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Standings\Models\Traits\Forms\AwardFormTrait;
use App\Features\Standings\Models\Traits\Tables\AwardTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\AwardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $event_id
 * @property string $title
 * @property int $points_tenths
 * @property string|null $active_key
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AwardWinner|null $activeWinner
 * @property-read Collection<int, AwardWinner> $winners
 * @property-read int|null $winners_count
 *
 * @method static \Database\Factories\AwardFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'event_id', 'title', 'points_tenths', 'active_key', 'archived_at'])]
final class Award extends Model
{
    use AwardFormTrait;
    use AwardTableTrait;

    /** @use HasFactory<AwardFactory> */
    use HasFactory;

    protected $table = 'awards';

    public static function activeKey(int $eventId, string $title): string
    {
        return $eventId.'|'.mb_strtolower(trim($title));
    }

    public function isArchived(): bool
    {
        return $this->archived_at instanceof CarbonImmutable;
    }

    /**
     * @return HasMany<AwardWinner, $this>
     */
    public function winners(): HasMany
    {
        return $this->hasMany(AwardWinner::class);
    }

    /**
     * @return HasOne<AwardWinner, $this>
     */
    public function activeWinner(): HasOne
    {
        return $this->hasOne(AwardWinner::class)->whereNull('removed_at');
    }

    protected static function newFactory(): AwardFactory
    {
        return AwardFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'event_id' => 'integer',
            'points_tenths' => 'integer',
            'archived_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
