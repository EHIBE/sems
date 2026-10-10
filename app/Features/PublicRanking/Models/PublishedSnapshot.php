<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\PublishedSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $version
 * @property array<array-key, mixed> $payload
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\PublishedSnapshotFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'version', 'payload'])]
final class PublishedSnapshot extends Model
{
    /** @use HasFactory<PublishedSnapshotFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'published_snapshots';

    protected static function newFactory(): PublishedSnapshotFactory
    {
        return PublishedSnapshotFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A published snapshot');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A published snapshot');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'version' => 'integer',
            'payload' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
