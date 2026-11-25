<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use App\Features\Events\DTOs\SessionData;
use Carbon\CarbonImmutable;
use Database\Factories\EventSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $event_id
 * @property int|null $venue_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string|null $label
 * @property numeric|null $day_number
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Collection<int, EventEntry> $entries
 * @property-read int|null $entries_count
 * @property-read Event|null $event
 *
 * @method static \Database\Factories\EventSessionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventSession onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventSession withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventSession withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'venue_id', 'starts_at', 'ends_at', 'label', 'day_number'])]
final class EventSession extends Model
{
    /** @use HasFactory<EventSessionFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'event_sessions';

    protected static function newFactory(): EventSessionFactory
    {
        return EventSessionFactory::new();
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsToMany<EventEntry, $this>
     */
    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(EventEntry::class, 'event_session_entries')->withTimestamps();
    }

    public function toData(?string $venueName): SessionData
    {
        return new SessionData(
            id: $this->id,
            eventId: $this->event_id,
            venueId: $this->venue_id,
            venueName: $venueName,
            startsAt: $this->starts_at,
            endsAt: $this->ends_at,
            label: $this->label,
            dayNumber: $this->day_number === null ? null : (string) $this->day_number,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'venue_id' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'day_number' => 'decimal:1',
        ];
    }
}
