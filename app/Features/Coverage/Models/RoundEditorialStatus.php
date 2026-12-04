<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models;

use App\Features\Coverage\Enums\EditorialStatus;
use Carbon\CarbonImmutable;
use Database\Factories\RoundEditorialStatusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $round_id
 * @property EditorialStatus $status
 * @property string|null $post_url
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\RoundEditorialStatusFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['round_id', 'status', 'post_url'])]
final class RoundEditorialStatus extends Model
{
    /** @use HasFactory<RoundEditorialStatusFactory> */
    use HasFactory;

    protected static function newFactory(): RoundEditorialStatusFactory
    {
        return RoundEditorialStatusFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_id' => 'integer',
            'status' => EditorialStatus::class,
        ];
    }
}
