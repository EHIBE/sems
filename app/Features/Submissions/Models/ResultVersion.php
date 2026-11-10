<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\Traits\Tables\ResultVersionTableTrait;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property int|null $round_id
 * @property int|null $scope_key
 * @property int $version_number
 * @property VersionState $state
 * @property bool $corrected
 * @property string|null $client_uuid
 * @property int|null $created_by
 * @property string|null $remarks
 * @property CarbonImmutable|null $client_created_at
 * @property int $photos_expected
 * @property int|null $reopened_from_id
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $release_at
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $locked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Attachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read Collection<int, ResultEntry> $entries
 * @property-read int|null $entries_count
 *
 * @method static \Database\Factories\ResultVersionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'event_id',
    'round_id',
    'version_number',
    'state',
    'corrected',
    'client_uuid',
    'created_by',
    'remarks',
    'client_created_at',
    'photos_expected',
    'reopened_from_id',
    'submitted_at',
    'approved_at',
    'release_at',
])]
final class ResultVersion extends Model
{
    /** @use HasFactory<ResultVersionFactory> */
    use HasFactory;

    use ResultVersionTableTrait;

    public const array LIFECYCLE_COLUMNS = ['state', 'submitted_at', 'approved_at', 'release_at', 'published_at', 'locked_at', 'updated_at'];

    /**
     * @return Builder<self>
     */
    public static function inScope(int $eventId, ?int $roundId): Builder
    {
        return self::query()
            ->where('event_id', $eventId)
            ->where('scope_key', $roundId ?? 0);
    }

    protected static function newFactory(): ResultVersionFactory
    {
        return ResultVersionFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $version): void {
            if ($version->getRawOriginal('state') === VersionState::Draft->value) {
                return;
            }

            if (array_diff(array_keys($version->getDirty()), self::LIFECYCLE_COLUMNS) !== []) {
                throw ImmutableRecordException::for('The content of a result version');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A result version');
        });
    }

    /**
     * @return HasMany<ResultEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(ResultEntry::class)->orderBy('id');
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->created_by === $userId;
    }

    public function isFinalRanking(): bool
    {
        return $this->round_id === null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'round_id' => 'integer',
            'version_number' => 'integer',
            'state' => VersionState::class,
            'corrected' => 'boolean',
            'created_by' => 'integer',
            'client_created_at' => 'immutable_datetime',
            'photos_expected' => 'integer',
            'reopened_from_id' => 'integer',
            'submitted_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
            'release_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'locked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
