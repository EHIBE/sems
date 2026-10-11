<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use Carbon\CarbonImmutable;
use Database\Factories\JudgeAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $judging_setup_id
 * @property int $judge_id
 * @property string $pin_hash
 * @property CarbonImmutable $pin_issued_at
 * @property CarbonImmutable|null $removed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Judge $judge
 * @property-read JudgingSetup $setup
 *
 * @method static \Database\Factories\JudgeAssignmentFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judging_setup_id', 'judge_id', 'pin_hash', 'pin_issued_at', 'removed_at'])]
#[Hidden(['pin_hash'])]
final class JudgeAssignment extends Model
{
    /** @use HasFactory<JudgeAssignmentFactory> */
    use HasFactory;

    protected static function newFactory(): JudgeAssignmentFactory
    {
        return JudgeAssignmentFactory::new();
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }

    /**
     * @return BelongsTo<Judge, $this>
     */
    public function judge(): BelongsTo
    {
        return $this->belongsTo(Judge::class);
    }

    /**
     * @return BelongsTo<JudgingSetup, $this>
     */
    public function setup(): BelongsTo
    {
        return $this->belongsTo(JudgingSetup::class, 'judging_setup_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judging_setup_id' => 'integer',
            'judge_id' => 'integer',
            'pin_issued_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
        ];
    }
}
