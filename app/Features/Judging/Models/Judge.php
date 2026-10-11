<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\TokenBearer;
use Carbon\CarbonImmutable;
use Database\Factories\JudgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property string $name
 * @property string $handle
 * @property string|null $affiliation
 * @property int $failed_attempts
 * @property CarbonImmutable|null $locked_until
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, JudgeAssignment> $assignments
 * @property-read int|null $assignments_count
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static \Database\Factories\JudgeFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'handle', 'affiliation'])]
final class Judge extends Model implements Actor, TokenBearer
{
    use HasApiTokens;

    /** @use HasFactory<JudgeFactory> */
    use HasFactory;

    protected static function newFactory(): JudgeFactory
    {
        return JudgeFactory::new();
    }

    public function toActorData(): ActorData
    {
        return new ActorData(ActorKind::Judge, $this->id, null, $this->handle);
    }

    public function isLockedOut(CarbonImmutable $now): bool
    {
        return $this->locked_until instanceof CarbonImmutable && $this->locked_until->greaterThan($now);
    }

    /**
     * @return HasMany<JudgeAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(JudgeAssignment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_attempts' => 'integer',
            'locked_until' => 'immutable_datetime',
        ];
    }
}
