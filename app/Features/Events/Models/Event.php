<?php

declare(strict_types=1);

namespace App\Features\Events\Models;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\SideLabels;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\Traits\Forms\EventFormTrait;
use App\Features\Events\Models\Traits\Infolists\EventInfolistTrait;
use App\Features\Events\Models\Traits\Tables\EventTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $edition_id
 * @property int $category_id
 * @property string $name
 * @property ScoringFormat $scoring_format
 * @property CompetitionFormat $competition_format
 * @property bool $has_grand_final_reset
 * @property int $period_count
 * @property int $final_period_count
 * @property string|null $period_label
 * @property string|null $extra_period_label
 * @property PeriodWinnerRule $period_winner_rule
 * @property SideLabels $side_labels
 * @property bool $one_place_per_college
 * @property bool $is_scored
 * @property bool $is_judged
 * @property bool $is_open_to_public
 * @property bool $releases_results
 * @property bool $is_pageant
 * @property int|null $parent_event_id
 * @property numeric|null $segment_weight
 * @property int|null $cut_size
 * @property TiePolicy $tie_policy
 * @property ForfeitPolicy $forfeit_policy
 * @property RoundRule $round_rule
 * @property int|null $release_delay_override
 * @property int|null $official_version_id
 * @property CarbonImmutable|null $locked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Collection<int, EventEntry> $entries
 * @property-read int|null $entries_count
 * @property-read Event|null $pageant
 * @property-read Collection<int, PointsTableRow> $pointsTableRows
 * @property-read int|null $points_table_rows_count
 * @property-read Collection<int, Event> $segments
 * @property-read int|null $segments_count
 * @property-read Collection<int, EventSession> $sessions
 * @property-read int|null $sessions_count
 * @property-read Collection<int, VolunteerAssignment> $volunteerAssignments
 * @property-read int|null $volunteer_assignments_count
 *
 * @method static \Database\Factories\EventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Event onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Event withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Event withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'edition_id',
    'category_id',
    'name',
    'scoring_format',
    'competition_format',
    'has_grand_final_reset',
    'period_count',
    'final_period_count',
    'period_label',
    'extra_period_label',
    'period_winner_rule',
    'side_labels',
    'one_place_per_college',
    'is_scored',
    'is_judged',
    'is_open_to_public',
    'releases_results',
    'is_pageant',
    'parent_event_id',
    'segment_weight',
    'cut_size',
    'tie_policy',
    'forfeit_policy',
    'round_rule',
    'release_delay_override',
])]
final class Event extends Model
{
    use EventFormTrait;
    use EventInfolistTrait;
    use EventTableTrait;

    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use SoftDeletes;

    protected static function newFactory(): EventFactory
    {
        return EventFactory::new();
    }

    /**
     * @return HasMany<EventSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class);
    }

    /**
     * @return HasMany<EventEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(EventEntry::class);
    }

    /**
     * @return HasMany<PointsTableRow, $this>
     */
    public function pointsTableRows(): HasMany
    {
        return $this->hasMany(PointsTableRow::class);
    }

    /**
     * @return HasMany<VolunteerAssignment, $this>
     */
    public function volunteerAssignments(): HasMany
    {
        return $this->hasMany(VolunteerAssignment::class);
    }

    /**
     * @return HasMany<self, $this>
     */
    public function segments(): HasMany
    {
        return $this->hasMany(self::class, 'parent_event_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function pageant(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_event_id');
    }

    public function isSegment(): bool
    {
        return $this->parent_event_id !== null;
    }

    public function segmentWeightHundredths(): ?int
    {
        return $this->segment_weight === null ? null : WeightFormat::fromDecimal((string) $this->segment_weight);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function hasApprovedResult(): bool
    {
        return $this->official_version_id !== null || $this->locked_at !== null;
    }

    public function toData(string $categoryName, bool $editionIsRehearsal): EventData
    {
        return new EventData(
            id: $this->id,
            editionId: $this->edition_id,
            categoryId: $this->category_id,
            categoryName: $categoryName,
            name: $this->name,
            scoringFormat: $this->scoring_format,
            isScored: $this->is_scored,
            isJudged: $this->is_judged,
            tiePolicy: $this->tie_policy,
            forfeitPolicy: $this->forfeit_policy,
            roundRule: $this->round_rule,
            releaseDelayOverride: $this->release_delay_override,
            officialVersionId: $this->official_version_id,
            lockedAt: $this->locked_at,
            editionIsRehearsal: $editionIsRehearsal,
            competitionFormat: $this->competition_format,
            isPageant: $this->is_pageant,
            parentEventId: $this->parent_event_id,
            segmentWeightHundredths: $this->segmentWeightHundredths(),
            isOpenToPublic: $this->is_open_to_public,
            releasesResults: $this->releases_results,
            match: $this->matchSettings(),
            isOnePlacePerCollege: $this->one_place_per_college,
            cutSize: $this->cut_size,
        );
    }

    public function matchSettings(): MatchSettingsData
    {
        return new MatchSettingsData(
            hasGrandFinalReset: $this->has_grand_final_reset,
            periodCount: $this->period_count,
            finalPeriodCount: $this->final_period_count,
            periodLabel: $this->period_label,
            extraPeriodLabel: $this->extra_period_label,
            periodWinnerRule: $this->period_winner_rule,
            sideLabels: $this->side_labels,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'category_id' => 'integer',
            'scoring_format' => ScoringFormat::class,
            'competition_format' => CompetitionFormat::class,
            'has_grand_final_reset' => 'boolean',
            'period_count' => 'integer',
            'final_period_count' => 'integer',
            'period_winner_rule' => PeriodWinnerRule::class,
            'side_labels' => SideLabels::class,
            'one_place_per_college' => 'boolean',
            'is_scored' => 'boolean',
            'is_judged' => 'boolean',
            'is_open_to_public' => 'boolean',
            'releases_results' => 'boolean',
            'is_pageant' => 'boolean',
            'parent_event_id' => 'integer',
            'segment_weight' => 'decimal:2',
            'cut_size' => 'integer',
            'tie_policy' => TiePolicy::class,
            'forfeit_policy' => ForfeitPolicy::class,
            'round_rule' => RoundRule::class,
            'release_delay_override' => 'integer',
            'official_version_id' => 'integer',
            'locked_at' => 'immutable_datetime',
        ];
    }
}
