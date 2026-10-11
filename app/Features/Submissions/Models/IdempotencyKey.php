<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models;

use Carbon\CarbonImmutable;
use Database\Factories\IdempotencyKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property int $actor_id
 * @property string $route
 * @property string $request_hash
 * @property int $response_status
 * @property array<array-key, mixed> $response_body
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\IdempotencyKeyFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['key', 'actor_id', 'route', 'request_hash', 'response_status', 'response_body', 'expires_at'])]
final class IdempotencyKey extends Model
{
    /** @use HasFactory<IdempotencyKeyFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): IdempotencyKeyFactory
    {
        return IdempotencyKeyFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'response_status' => 'integer',
            'response_body' => 'array',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
