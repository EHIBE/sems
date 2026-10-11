<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Standings\DTOs\TieDecisionInput;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\TieDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property array<array-key, mixed> $department_ids
 * @property array<array-key, mixed> $decided_order
 * @property int $decided_by
 * @property string $reason
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\TieDecisionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'department_ids', 'decided_order', 'decided_by', 'reason'])]
final class TieDecision extends Model
{
    /** @use HasFactory<TieDecisionFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'tie_decisions';

    public function toInput(): TieDecisionInput
    {
        return new TieDecisionInput(
            id: $this->id,
            departmentIds: $this->integers('department_ids'),
            decidedOrder: $this->integers('decided_order'),
        );
    }

    protected static function newFactory(): TieDecisionFactory
    {
        return TieDecisionFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A tie decision');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A tie decision');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'department_ids' => 'array',
            'decided_order' => 'array',
            'decided_by' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return list<int>
     */
    private function integers(string $attribute): array
    {
        $stored = $this->getAttribute($attribute);

        if (! is_array($stored)) {
            return [];
        }

        $integers = [];

        foreach ($stored as $value) {
            if (is_int($value)) {
                $integers[] = $value;
            }
        }

        return $integers;
    }
}
