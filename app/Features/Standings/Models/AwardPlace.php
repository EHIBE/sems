<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $award_id
 * @property int $place
 * @property int $points_tenths
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Fillable(['award_id', 'place', 'points_tenths'])]
final class AwardPlace extends Model
{
    protected $table = 'award_places';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'award_id' => 'integer',
            'place' => 'integer',
            'points_tenths' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
