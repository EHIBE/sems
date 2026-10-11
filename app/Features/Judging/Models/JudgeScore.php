<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Features\Judging\Support\FixedPoint;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\JudgeScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $judge_assignment_id
 * @property int $round_id
 * @property int $event_entry_id
 * @property int $criterion_id
 * @property int $revision
 * @property numeric $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\JudgeScoreFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judge_assignment_id', 'round_id', 'event_entry_id', 'criterion_id', 'revision', 'value'])]
final class JudgeScore extends Model
{
    /** @use HasFactory<JudgeScoreFactory> */
    use HasFactory;

    protected static function newFactory(): JudgeScoreFactory
    {
        return JudgeScoreFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $score): void {
            if ($score->isLockedRevision()) {
                throw ImmutableRecordException::for('A locked judge score');
            }
        });

        self::deleting(static function (self $score): void {
            if ($score->isLockedRevision()) {
                throw ImmutableRecordException::for('A locked judge score');
            }
        });
    }

    public function valueThousandths(): int
    {
        return FixedPoint::fromStored($this->value, FixedPoint::THOUSANDTHS) ?? 0;
    }

    private function isLockedRevision(): bool
    {
        return JudgeRoundLock::query()
            ->where('judge_assignment_id', $this->getOriginal('judge_assignment_id'))
            ->where('round_id', $this->getOriginal('round_id'))
            ->where('revision', $this->getOriginal('revision'))
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judge_assignment_id' => 'integer',
            'round_id' => 'integer',
            'event_entry_id' => 'integer',
            'criterion_id' => 'integer',
            'revision' => 'integer',
            'value' => 'decimal:3',
        ];
    }
}
