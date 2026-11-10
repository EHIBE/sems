<?php

declare(strict_types=1);

namespace App\Features\Editions\Models;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Models\Casts\DateOnly;
use App\Features\Editions\Models\Traits\Forms\EditionFormTrait;
use App\Features\Editions\Models\Traits\Tables\EditionTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property int $year
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property EditionStatus $status
 * @property EditionKind $kind
 * @property int $release_delay_minutes
 * @property OverallScoringMethod $overall_scoring_method
 * @property int|null $active_real_slot
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\EditionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'year', 'starts_on', 'ends_on', 'status', 'kind', 'release_delay_minutes', 'overall_scoring_method'])]
final class Edition extends Model
{
    use EditionFormTrait;
    use EditionTableTrait;

    /** @use HasFactory<EditionFactory> */
    use HasFactory;

    public const int DEFAULT_RELEASE_DELAY_MINUTES = 120;

    protected static function newFactory(): EditionFactory
    {
        return EditionFactory::new();
    }

    public function isRehearsal(): bool
    {
        return $this->kind === EditionKind::Rehearsal;
    }

    public function toData(): EditionData
    {
        return new EditionData(
            id: $this->id,
            name: $this->name,
            year: $this->year,
            startsOn: $this->starts_on,
            endsOn: $this->ends_on,
            status: $this->status,
            kind: $this->kind,
            releaseDelayMinutes: $this->release_delay_minutes,
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function auditValues(): array
    {
        return [
            'name' => $this->name,
            'year' => $this->year,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'release_delay_minutes' => $this->release_delay_minutes,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_on' => DateOnly::class,
            'ends_on' => DateOnly::class,
            'status' => EditionStatus::class,
            'kind' => EditionKind::class,
            'release_delay_minutes' => 'integer',
            'overall_scoring_method' => OverallScoringMethod::class,
        ];
    }
}
