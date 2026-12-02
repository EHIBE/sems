<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $award_id
 * @property int $event_id
 * @property int $weight_hundredths
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Fillable(['award_id', 'event_id', 'weight_hundredths'])]
final class AwardSegment extends Model
{
    protected $table = 'award_segments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'award_id' => 'integer',
            'event_id' => 'integer',
            'weight_hundredths' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
