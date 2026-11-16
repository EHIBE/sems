<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models;

use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Traits\Forms\RoundFormTrait;
use App\Features\Scoring\Models\Traits\Tables\RoundTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property int $sequence
 * @property RoundKind $kind
 * @property int|null $official_version_id
 * @property array<array-key, mixed>|null $entry_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\RoundFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['event_id', 'name', 'sequence', 'kind', 'entry_order'])]
final class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory;

    use RoundFormTrait;
    use RoundTableTrait;

    protected static function newFactory(): RoundFactory
    {
        return RoundFactory::new();
    }

    public function toData(): RoundData
    {
        return new RoundData(
            id: $this->id,
            eventId: $this->event_id,
            name: $this->name,
            sequence: $this->sequence,
            kind: $this->kind,
            officialVersionId: $this->official_version_id,
            entryOrder: $this->entryOrder(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        return [
            'event_id' => $this->event_id,
            'name' => $this->name,
            'sequence' => $this->sequence,
            'kind' => $this->kind->value,
            'entry_order' => $this->entryOrder(),
        ];
    }

    /**
     * @return list<int>
     */
    public function entryOrder(): array
    {
        $stored = $this->getAttribute('entry_order');

        if (! is_array($stored)) {
            return [];
        }

        $entryIds = [];

        foreach ($stored as $entryId) {
            if (is_int($entryId)) {
                $entryIds[] = $entryId;
            }
        }

        return $entryIds;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'sequence' => 'integer',
            'kind' => RoundKind::class,
            'official_version_id' => 'integer',
            'entry_order' => 'array',
        ];
    }
}
