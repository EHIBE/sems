<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\AdditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $team_id
 * @property int|null $event_id
 * @property int|null $deduction_report_id
 * @property int $points_tenths
 * @property string $title
 * @property CarbonImmutable $awarded_on
 * @property int|null $place
 * @property string|null $note
 * @property int $recorded_by
 * @property string|null $active_key
 * @property CarbonImmutable|null $removed_at
 * @property int|null $removed_by
 * @property string|null $removal_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AwardWinner|null $awardWinner
 *
 * @method static \Database\Factories\AdditionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'team_id', 'event_id', 'deduction_report_id', 'points_tenths', 'title', 'awarded_on', 'place', 'note', 'recorded_by', 'active_key', 'removed_at', 'removed_by', 'removal_reason'])]
final class Addition extends Model
{
    /** @use HasFactory<AdditionFactory> */
    use HasFactory;

    protected $table = 'additions';

    public static function activeKey(int $editionId, int $teamId, string $awardedOn, string $title): string
    {
        return $editionId.'|'.$teamId.'|'.$awardedOn.'|'.mb_strtolower(trim($title));
    }

    public function isActive(): bool
    {
        return ! $this->removed_at instanceof CarbonImmutable;
    }

    /**
     * @return HasOne<AwardWinner, $this>
     */
    public function awardWinner(): HasOne
    {
        return $this->hasOne(AwardWinner::class);
    }

    protected static function newFactory(): AdditionFactory
    {
        return AdditionFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $addition): void {
            if ($addition->getOriginal('removed_at') !== null || array_diff(array_keys($addition->getDirty()), ['removed_at', 'removed_by', 'removal_reason', 'active_key', 'updated_at']) !== []) {
                throw ImmutableRecordException::for('An addition');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('An addition');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'team_id' => 'integer',
            'event_id' => 'integer',
            'deduction_report_id' => 'integer',
            'points_tenths' => 'integer',
            'awarded_on' => 'immutable_date',
            'place' => 'integer',
            'recorded_by' => 'integer',
            'removed_at' => 'immutable_datetime',
            'removed_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
