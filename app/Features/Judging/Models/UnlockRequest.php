<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\UnlockRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $judge_assignment_id
 * @property int $round_id
 * @property int $requested_by
 * @property string $reason
 * @property UnlockRequestStatus $status
 * @property int|null $answered_by
 * @property CarbonImmutable|null $answered_at
 * @property string|null $answer_reason
 * @property CarbonImmutable $created_at
 * @property-read JudgeAssignment $assignment
 *
 * @method static \Database\Factories\UnlockRequestFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judge_assignment_id', 'round_id', 'requested_by', 'reason', 'status'])]
final class UnlockRequest extends Model
{
    /** @use HasFactory<UnlockRequestFactory> */
    use HasFactory;

    private const array ANSWER_COLUMNS = ['status', 'answered_by', 'answered_at', 'answer_reason'];

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): UnlockRequestFactory
    {
        return UnlockRequestFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $request): void {
            $changed = array_keys($request->getDirty());

            if ($request->getRawOriginal('status') !== UnlockRequestStatus::Pending->value || array_diff($changed, self::ANSWER_COLUMNS) !== []) {
                throw ImmutableRecordException::for('An answered unlock request');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('An unlock request');
        });
    }

    public function isPending(): bool
    {
        return $this->status === UnlockRequestStatus::Pending;
    }

    /**
     * @return BelongsTo<JudgeAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JudgeAssignment::class, 'judge_assignment_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judge_assignment_id' => 'integer',
            'round_id' => 'integer',
            'requested_by' => 'integer',
            'status' => UnlockRequestStatus::class,
            'answered_by' => 'integer',
            'answered_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
