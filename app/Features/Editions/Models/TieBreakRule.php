<?php

declare(strict_types=1);

namespace App\Features\Editions\Models;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use Carbon\CarbonImmutable;
use Database\Factories\TieBreakRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $position
 * @property TieRuleType $rule_type
 * @property int|null $param_event_id
 * @property int|null $param_category_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Edition $edition
 *
 * @method static \Database\Factories\TieBreakRuleFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'position', 'rule_type', 'param_event_id', 'param_category_id'])]
final class TieBreakRule extends Model
{
    /** @use HasFactory<TieBreakRuleFactory> */
    use HasFactory;

    protected static function newFactory(): TieBreakRuleFactory
    {
        return TieBreakRuleFactory::new();
    }

    /**
     * @return BelongsTo<Edition, $this>
     */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    public function toData(): TieBreakRuleData
    {
        return new TieBreakRuleData(
            position: $this->position,
            type: $this->rule_type,
            parameterEventId: $this->param_event_id,
            parameterCategoryId: $this->param_category_id,
        );
    }

    /**
     * @return array{position: int, type: string, event_id: int|null, category_id: int|null}
     */
    public function auditValues(): array
    {
        return [
            'position' => $this->position,
            'type' => $this->rule_type->value,
            'event_id' => $this->param_event_id,
            'category_id' => $this->param_category_id,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'position' => 'integer',
            'rule_type' => TieRuleType::class,
            'param_event_id' => 'integer',
            'param_category_id' => 'integer',
        ];
    }
}
