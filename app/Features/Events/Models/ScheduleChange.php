<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\ScheduleChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $event_session_id
 * @property int $changed_by
 * @property array<array-key, mixed> $before
 * @property array<array-key, mixed> $after
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\ScheduleChangeFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_session_id', 'changed_by', 'before', 'after'])]
final class ScheduleChange extends Model
{
    /** @use HasFactory<ScheduleChangeFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'schedule_changes';

    protected static function newFactory(): ScheduleChangeFactory
    {
        return ScheduleChangeFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('The schedule change log');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('The schedule change log');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_session_id' => 'integer',
            'changed_by' => 'integer',
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
