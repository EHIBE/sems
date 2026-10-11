<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models;

use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\ForfeitReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property int $event_entry_id
 * @property int $reported_by
 * @property string $reason
 * @property ForfeitReportStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Attachment> $attachments
 * @property-read int|null $attachments_count
 *
 * @method static \Database\Factories\ForfeitReportFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'event_entry_id', 'reported_by', 'reason', 'status'])]
final class ForfeitReport extends Model
{
    /** @use HasFactory<ForfeitReportFactory> */
    use HasFactory;

    public const array LIFECYCLE_COLUMNS = ['status', 'updated_at'];

    protected static function newFactory(): ForfeitReportFactory
    {
        return ForfeitReportFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $report): void {
            if (array_diff(array_keys($report->getDirty()), self::LIFECYCLE_COLUMNS) !== []) {
                throw ImmutableRecordException::for('The content of a forfeit report');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A forfeit report');
        });
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function toData(): ForfeitReportData
    {
        return new ForfeitReportData(
            id: $this->id,
            eventId: $this->event_id,
            eventEntryId: $this->event_entry_id,
            reportedBy: $this->reported_by,
            reason: $this->reason,
            status: $this->status,
            createdAt: $this->created_at,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'event_entry_id' => 'integer',
            'reported_by' => 'integer',
            'status' => ForfeitReportStatus::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
