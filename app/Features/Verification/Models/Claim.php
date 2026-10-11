<?php

declare(strict_types=1);

namespace App\Features\Verification\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $result_version_id
 * @property int $claimed_by
 * @property CarbonImmutable $claimed_at
 * @property CarbonImmutable $expires_at
 *
 * @method static \Database\Factories\ClaimFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['result_version_id', 'claimed_by', 'claimed_at', 'expires_at'])]
final class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'verification_claims';

    public function hasExpiredAt(CarbonImmutable $moment): bool
    {
        return $this->expires_at->lessThanOrEqualTo($moment);
    }

    public function isHeldBy(int $userId): bool
    {
        return $this->claimed_by === $userId;
    }

    protected static function newFactory(): ClaimFactory
    {
        return ClaimFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_version_id' => 'integer',
            'claimed_by' => 'integer',
            'claimed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
