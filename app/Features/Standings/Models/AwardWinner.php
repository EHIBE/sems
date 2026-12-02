<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\AwardWinnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $award_id
 * @property int $team_id
 * @property int $place
 * @property int $deliberation_id
 * @property int|null $addition_id
 * @property array<array-key, mixed> $winner_names
 * @property CarbonImmutable $awarded_on
 * @property int $recorded_by
 * @property int|null $active_key
 * @property CarbonImmutable|null $removed_at
 * @property int|null $removed_by
 * @property string|null $removal_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Award $award
 *
 * @method static \Database\Factories\AwardWinnerFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['award_id', 'team_id', 'place', 'deliberation_id', 'addition_id', 'winner_names', 'awarded_on', 'recorded_by', 'active_key', 'removed_at', 'removed_by', 'removal_reason'])]
final class AwardWinner extends Model
{
    /** @use HasFactory<AwardWinnerFactory> */
    use HasFactory;

    protected $table = 'award_winners';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['place' => 1];

    public function isActive(): bool
    {
        return ! $this->removed_at instanceof CarbonImmutable;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_values(array_filter($this->winner_names, is_string(...)));
    }

    public function namesText(): string
    {
        return implode(', ', $this->names());
    }

    /**
     * @return BelongsTo<Award, $this>
     */
    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class);
    }

    protected static function newFactory(): AwardWinnerFactory
    {
        return AwardWinnerFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $winner): void {
            if ($winner->getOriginal('removed_at') !== null || array_diff(array_keys($winner->getDirty()), ['removed_at', 'removed_by', 'removal_reason', 'active_key', 'updated_at']) !== []) {
                throw ImmutableRecordException::for('An award winner');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('An award winner');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'award_id' => 'integer',
            'team_id' => 'integer',
            'place' => 'integer',
            'deliberation_id' => 'integer',
            'addition_id' => 'integer',
            'winner_names' => 'array',
            'awarded_on' => 'immutable_date',
            'recorded_by' => 'integer',
            'active_key' => 'integer',
            'removed_at' => 'immutable_datetime',
            'removed_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
