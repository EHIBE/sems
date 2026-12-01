<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models;

use App\Features\PublicRanking\Enums\CurtainMode;
use Database\Factories\CurtainScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CurtainMode $mode
 *
 * @method static \Database\Factories\CurtainScheduleFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'hide_after_last_event', 'hide_at', 'mode', 'headline', 'message', 'follow_url', 'last_hidden_on'])]
final class CurtainSchedule extends Model
{
    /** @use HasFactory<CurtainScheduleFactory> */
    use HasFactory;

    protected $table = 'curtain_schedules';

    protected static function newFactory(): CurtainScheduleFactory
    {
        return CurtainScheduleFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'hide_after_last_event' => 'boolean',
            'mode' => CurtainMode::class,
            'last_hidden_on' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
