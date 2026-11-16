<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Standings\Enums\DeliberationStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\DeliberationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property DeliberationStatus $status
 * @property CarbonImmutable $started_at
 * @property int $started_by
 * @property CarbonImmutable|null $finalized_at
 * @property int|null $finalized_by
 * @property string|null $finalize_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\DeliberationFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'status', 'started_at', 'started_by', 'finalized_at', 'finalized_by', 'finalize_note'])]
final class Deliberation extends Model
{
    /** @use HasFactory<DeliberationFactory> */
    use HasFactory;

    protected $table = 'deliberations';

    public static function lockedFor(int $editionId): ?self
    {
        return self::query()->where('edition_id', $editionId)->lockForUpdate()->first();
    }

    protected static function newFactory(): DeliberationFactory
    {
        return DeliberationFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $deliberation): void {
            if ($deliberation->getOriginal('status') === DeliberationStatus::Finalized) {
                throw ImmutableRecordException::for('A finalized deliberation');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A deliberation');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'status' => DeliberationStatus::class,
            'started_at' => 'immutable_datetime',
            'started_by' => 'integer',
            'finalized_at' => 'immutable_datetime',
            'finalized_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
