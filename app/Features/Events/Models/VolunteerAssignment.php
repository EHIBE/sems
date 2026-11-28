<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use Carbon\CarbonImmutable;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $event_id
 * @property int|null $round_id
 * @property int|null $scope_key
 * @property int $user_id
 * @property bool $is_primary
 * @property int|null $primary_slot
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event|null $event
 *
 * @method static \Database\Factories\VolunteerAssignmentFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'round_id', 'user_id', 'is_primary'])]
final class VolunteerAssignment extends Model
{
    /** @use HasFactory<VolunteerAssignmentFactory> */
    use HasFactory;

    protected $table = 'volunteer_assignments';

    protected static function newFactory(): VolunteerAssignmentFactory
    {
        return VolunteerAssignmentFactory::new();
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
            'round_id' => 'integer',
            'scope_key' => 'integer',
            'user_id' => 'integer',
            'is_primary' => 'boolean',
        ];
    }
}
