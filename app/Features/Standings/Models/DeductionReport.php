<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\ReportDirection;
use App\Features\Standings\Support\PointsText;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\DeductionReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $edition_id
 * @property ReportDirection $direction
 * @property int|null $event_id
 * @property int|null $category_id
 * @property int $team_id
 * @property int|null $round_id
 * @property DeductionKind $kind
 * @property int|null $points_tenths
 * @property int|null $percent_hundredths
 * @property string $guideline_article
 * @property string $note
 * @property CarbonImmutable $occurred_at
 * @property DeductionReportStatus $status
 * @property int $filed_by
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $review_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Deduction|null $activeDeduction
 * @property-read Collection<int, DeductionReportPhoto> $photos
 * @property-read int|null $photos_count
 *
 * @method static \Database\Factories\DeductionReportFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'direction', 'event_id', 'category_id', 'team_id', 'round_id', 'kind', 'points_tenths', 'percent_hundredths', 'guideline_article', 'note', 'occurred_at', 'status', 'filed_by', 'reviewed_by', 'reviewed_at', 'review_reason'])]
final class DeductionReport extends Model
{
    /** @use HasFactory<DeductionReportFactory> */
    use HasFactory;

    protected $table = 'deduction_reports';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['kind' => 'fixed', 'direction' => 'deduction'];

    /**
     * @return HasMany<DeductionReportPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(DeductionReportPhoto::class)->orderBy('id');
    }

    /**
     * @return HasOne<Deduction, $this>
     */
    public function activeDeduction(): HasOne
    {
        return $this->hasOne(Deduction::class)->whereNull('removed_at');
    }

    public function amountText(): string
    {
        return match ($this->kind) {
            DeductionKind::Fixed => PointsText::fromTenths($this->points_tenths ?? 0).' points',
            DeductionKind::PerJudge => PointsText::fromTenths($this->points_tenths ?? 0).' points per judge',
            DeductionKind::Percent => WeightFormat::toDecimal($this->percent_hundredths ?? 0).' % of the segment score',
        };
    }

    /**
     * @return array{points_tenths: int|null, kind?: string, percent_hundredths?: int|null}
     */
    public function amountAudit(): array
    {
        $amount = ['points_tenths' => $this->points_tenths];

        return $this->kind === DeductionKind::Fixed ? $amount : [...$amount, 'kind' => $this->kind->value, 'percent_hundredths' => $this->percent_hundredths];
    }

    public function isAddition(): bool
    {
        return $this->direction->isAddition();
    }

    public function reason(): string
    {
        return mb_strimwidth($this->guideline_article.': '.$this->note, 0, DeductionData::MAXIMUM_REASON_LENGTH, '...');
    }

    protected static function newFactory(): DeductionReportFactory
    {
        return DeductionReportFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (self $report): void {
            $original = $report->getOriginal('status');

            if ($original === DeductionReportStatus::Pending) {
                return;
            }

            $reopening = $original === DeductionReportStatus::Approved && $report->status === DeductionReportStatus::Pending
                && array_diff(array_keys($report->getDirty()), ['status', 'reviewed_by', 'reviewed_at', 'review_reason', 'updated_at']) === [];

            if (! $reopening) {
                throw ImmutableRecordException::for('A reviewed deduction report');
            }
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A deduction report');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'direction' => ReportDirection::class,
            'event_id' => 'integer',
            'category_id' => 'integer',
            'team_id' => 'integer',
            'round_id' => 'integer',
            'kind' => DeductionKind::class,
            'points_tenths' => 'integer',
            'percent_hundredths' => 'integer',
            'occurred_at' => 'immutable_datetime',
            'status' => DeductionReportStatus::class,
            'filed_by' => 'integer',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
