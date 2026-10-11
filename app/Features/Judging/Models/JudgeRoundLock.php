<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\JudgeRoundLockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $judge_assignment_id
 * @property int $round_id
 * @property int $revision
 * @property CarbonImmutable $locked_at
 * @property CarbonImmutable|null $unlocked_at
 * @property int|null $unlocked_by
 * @property string|null $unlock_reason
 *
 * @method static \Database\Factories\JudgeRoundLockFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judge_assignment_id', 'round_id', 'revision', 'locked_at'])]
final class JudgeRoundLock extends Model
{
    /** @use HasFactory<JudgeRoundLockFactory> */
    use HasFactory;

    private const array UNLOCK_COLUMNS = ['unlocked_at', 'unlocked_by', 'unlock_reason'];

    public $timestamps = false;

    protected static function newFactory(): JudgeRoundLockFactory
    {
        return JudgeRoundLockFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $lock): void {
            $changed = array_keys($lock->getDirty());

            if ($lock->getRawOriginal('unlocked_at') !== null || array_diff($changed, self::UNLOCK_COLUMNS) !== []) {
                throw ImmutableRecordException::for('A judge round lock');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A judge round lock');
        });
    }

    public function isLocked(): bool
    {
        return $this->unlocked_at === null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judge_assignment_id' => 'integer',
            'round_id' => 'integer',
            'revision' => 'integer',
            'locked_at' => 'immutable_datetime',
            'unlocked_at' => 'immutable_datetime',
            'unlocked_by' => 'integer',
        ];
    }
}
