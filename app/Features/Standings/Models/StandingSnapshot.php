<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Standings\Enums\StandingView;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\StandingSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property StandingView $view
 * @property CarbonImmutable $computed_at
 * @property array<array-key, mixed> $rows
 * @property string $inputs_hash
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\StandingSnapshotFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'view', 'computed_at', 'rows', 'inputs_hash'])]
final class StandingSnapshot extends Model
{
    /** @use HasFactory<StandingSnapshotFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'standing_snapshots';

    public static function latestFor(int $editionId, StandingView $view): ?self
    {
        return self::query()
            ->where('edition_id', $editionId)
            ->where('view', $view)
            ->orderByDesc('computed_at')
            ->orderByDesc('id')
            ->first();
    }

    protected static function newFactory(): StandingSnapshotFactory
    {
        return StandingSnapshotFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A standings snapshot');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A standings snapshot');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'view' => StandingView::class,
            'computed_at' => 'immutable_datetime',
            'rows' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
