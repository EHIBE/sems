<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EventEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $event_id
 * @property int $department_id
 * @property string|null $label
 * @property string|null $label_key
 * @property string|null $participant_names
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Event|null $event
 *
 * @method static \Database\Factories\EventEntryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventEntry onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventEntry withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventEntry withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'department_id', 'label'])]
final class EventEntry extends Model
{
    /** @use HasFactory<EventEntryFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'event_entries';

    protected static function newFactory(): EventEntryFactory
    {
        return EventEntryFactory::new();
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'department_id' => 'integer',
        ];
    }
}
