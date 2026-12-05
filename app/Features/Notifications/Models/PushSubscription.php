<?php

declare(strict_types=1);

namespace App\Features\Notifications\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PushSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $p256dh
 * @property string $auth
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\PushSubscriptionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth'])]
final class PushSubscription extends Model
{
    /** @use HasFactory<PushSubscriptionFactory> */
    use HasFactory;

    public static function hashOf(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    protected static function newFactory(): PushSubscriptionFactory
    {
        return PushSubscriptionFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'endpoint' => 'encrypted',
            'p256dh' => 'encrypted',
            'auth' => 'encrypted',
        ];
    }
}
