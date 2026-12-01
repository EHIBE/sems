<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models;

use App\Features\PublicRanking\Enums\CurtainMode;
use Carbon\CarbonImmutable;
use Database\Factories\StandingsCurtainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property CurtainMode $mode
 * @property string $headline
 * @property string|null $message
 * @property CarbonImmutable|null $reveal_at
 * @property string|null $follow_url
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\StandingsCurtainFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'mode', 'headline', 'message', 'reveal_at', 'follow_url'])]
final class StandingsCurtain extends Model
{
    /** @use HasFactory<StandingsCurtainFactory> */
    use HasFactory;

    protected $table = 'standings_curtains';

    protected static function newFactory(): StandingsCurtainFactory
    {
        return StandingsCurtainFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'mode' => CurtainMode::class,
            'reveal_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
