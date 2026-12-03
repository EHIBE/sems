<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models;

use App\Features\Scoring\Enums\EntryStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\ResultEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $result_version_id
 * @property int $event_entry_id
 * @property EntryStatus $status
 * @property int|null $rank
 * @property numeric|null $raw_score
 * @property array<array-key, mixed>|null $period_scores
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\ResultEntryFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['result_version_id', 'event_entry_id', 'status', 'rank', 'raw_score', 'period_scores'])]
final class ResultEntry extends Model
{
    /** @use HasFactory<ResultEntryFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): ResultEntryFactory
    {
        return ResultEntryFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A result entry');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A result entry');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_version_id' => 'integer',
            'event_entry_id' => 'integer',
            'status' => EntryStatus::class,
            'rank' => 'integer',
            'raw_score' => 'decimal:3',
            'period_scores' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
