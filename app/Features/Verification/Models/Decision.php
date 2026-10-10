<?php

declare(strict_types=1);

namespace App\Features\Verification\Models;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\DecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $result_version_id
 * @property int|null $decided_by
 * @property VerificationDecision $decision
 * @property VersionState|null $from_state
 * @property VersionState|null $to_state
 * @property string|null $reason
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\DecisionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['result_version_id', 'decided_by', 'decision', 'from_state', 'to_state', 'reason', 'created_at'])]
final class Decision extends Model
{
    /** @use HasFactory<DecisionFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'verification_decisions';

    public function toData(): DecisionData
    {
        return new DecisionData(
            id: $this->id,
            resultVersionId: $this->result_version_id,
            decidedBy: $this->decided_by,
            decision: $this->decision,
            fromState: $this->from_state,
            toState: $this->to_state,
            reason: $this->reason,
            createdAt: $this->created_at,
        );
    }

    protected static function newFactory(): DecisionFactory
    {
        return DecisionFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A verification decision');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A verification decision');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_version_id' => 'integer',
            'decided_by' => 'integer',
            'decision' => VerificationDecision::class,
            'from_state' => VersionState::class,
            'to_state' => VersionState::class,
            'created_at' => 'immutable_datetime',
        ];
    }
}
