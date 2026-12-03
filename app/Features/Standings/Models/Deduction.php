<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\DeductionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $deliberation_id
 * @property int|null $deduction_report_id
 * @property int|null $event_id
 * @property int|null $category_id
 * @property int $team_id
 * @property int $points_tenths
 * @property string $reason
 * @property int $recorded_by
 * @property CarbonImmutable|null $removed_at
 * @property int|null $removed_by
 * @property string|null $removal_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\DeductionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'deliberation_id', 'deduction_report_id', 'event_id', 'category_id', 'team_id', 'points_tenths', 'reason', 'recorded_by', 'removed_at', 'removed_by', 'removal_reason'])]
final class Deduction extends Model
{
    /** @use HasFactory<DeductionFactory> */
    use HasFactory;

    protected $table = 'deductions';

    public function isActive(): bool
    {
        return ! $this->removed_at instanceof CarbonImmutable;
    }

    public function toInput(?CarbonImmutable $reportOccurredAt = null): DeductionInput
    {
        $occurredOn = $this->category_id === null ? null : ($reportOccurredAt ?? $this->created_at)?->setTimezone(DeductionReportData::TIMEZONE)->toDateString();

        return new DeductionInput($this->id, $this->event_id, $this->team_id, $this->points_tenths, $this->category_id, $occurredOn);
    }

    protected static function newFactory(): DeductionFactory
    {
        return DeductionFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $deduction): void {
            if ($deduction->getOriginal('removed_at') !== null || array_diff(array_keys($deduction->getDirty()), ['removed_at', 'removed_by', 'removal_reason', 'updated_at']) !== []) {
                throw ImmutableRecordException::for('A deduction');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A deduction');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'deliberation_id' => 'integer',
            'deduction_report_id' => 'integer',
            'event_id' => 'integer',
            'category_id' => 'integer',
            'team_id' => 'integer',
            'points_tenths' => 'integer',
            'recorded_by' => 'integer',
            'removed_at' => 'immutable_datetime',
            'removed_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
