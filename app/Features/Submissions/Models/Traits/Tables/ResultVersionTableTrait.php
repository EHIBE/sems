<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Traits\Tables;

use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Features\Submissions\Support\PeriodScoreLine;
use App\Features\Submissions\Support\PublicationStatus;
use App\Features\Submissions\Support\RawScore;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryTag;
use App\Features\Submissions\Support\SummaryText;
use App\Filament\Components\Labels\ResultLabels;
use App\Filament\Components\Labels\ResultPath;
use App\Filament\Components\Queries\ResultListingContext;
use App\Shared\Settings\BrandingLabel;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

trait ResultVersionTableTrait
{
    public const string UNVERIFIED_NOTE = 'Unverified. Can change.';

    /**
     * @return list<string>
     */
    public static function feedStates(): array
    {
        return array_map(static fn (VersionState $state): string => $state->value, [
            VersionState::Submitted,
            VersionState::UnderReview,
            VersionState::Approved,
            VersionState::Locked,
            VersionState::Rejected,
        ]);
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function getMonitorTableSchema(): array
    {
        return [
            TextColumn::make('event_name')
                ->label('Event')
                ->description(fn (ResultVersion $record, ResultListingContext $context): string => $context->categoryName($record->event_id))
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->eventName($record->event_id)),
            TextColumn::make('scope')
                ->label('Scope')
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id))
                ->visibleFrom('md'),
            TextColumn::make('version_number')
                ->label('Version')
                ->prefix('v')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('state')
                ->label('State')
                ->badge()
                ->description(fn (ResultVersion $record): ?View => ResultPath::of($record))
                ->sortable(),
            self::publicationColumn(),
            TextColumn::make('submitted_at')
                ->label('Age')
                ->state(fn (ResultVersion $record, Clock $clock): string => self::age($record, $clock))
                ->sortable()
                ->visibleFrom('md'),
            TextColumn::make('created_by')
                ->label('Entered by')
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->actorName($record->created_by))
                ->visibleFrom('md'),
            TextColumn::make('photos')
                ->label('Photos')
                ->icon(Heroicon::OutlinedPhoto)
                ->state(fn (ResultVersion $record): string => $record->attachments_count.' of '.$record->photos_expected)
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->label('Last change ('.DisplayTime::timezone().')')
                ->dateTime('Y-m-d H:i', DisplayTime::timezone())
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    public static function getMonitorFilters(): array
    {
        return [
            SelectFilter::make('state')
                ->label('State')
                ->options(ResultLabels::stateOptions(VersionState::official())),
            SelectFilter::make('event_id')
                ->label('Event')
                ->options(fn (ResultListingContext $context): array => $context->eventOptions())
                ->searchable(),
        ];
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function getFeedTableSchema(): array
    {
        return [
            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->state(fn (ResultVersion $record): string => self::tag($record)?->label() ?? '')
                ->icon(fn (ResultVersion $record): ?Heroicon => self::tagIcon($record))
                ->color(fn (ResultVersion $record): string => self::tagColor($record))
                ->description(fn (ResultVersion $record): ?View => ResultPath::of($record)),
            self::publicationColumn(),
            TextColumn::make('event_name')
                ->label('Event')
                ->description(fn (ResultVersion $record, ResultListingContext $context): string => $context->categoryName($record->event_id))
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->eventName($record->event_id)),
            TextColumn::make('category')
                ->label('Category')
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->categoryName($record->event_id))
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('scope')
                ->label('Scope')
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id))
                ->visibleFrom('md'),
            TextColumn::make('ranks')
                ->label('Result')
                ->state(fn (ResultVersion $record, ResultListingContext $context): string => self::ranks($record, $context))
                ->description(fn (ResultVersion $record, ResultListingContext $context): ?string => self::periodLine($record, $context)),
            TextColumn::make('note')
                ->label('Note')
                ->state(fn (ResultVersion $record): string => self::isUnverifiedVersion($record) ? self::UNVERIFIED_NOTE : '')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->label('Updated ('.DisplayTime::timezone().')')
                ->dateTime('Y-m-d H:i', DisplayTime::timezone())
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('summary')
                ->label('Summary')
                ->state('Copy summary')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->copyable()
                ->copyableState(fn (ResultVersion $record, ResultListingContext $context): string => self::summary($record, $context))
                ->copyMessage('Summary copied'),
        ];
    }

    /**
     * @return array<int, Filter|SelectFilter>
     */
    public static function getFeedFilters(): array
    {
        return [
            SelectFilter::make('state')
                ->label('Status')
                ->options(self::feedStateOptions()),
            SelectFilter::make('category')
                ->label('Category')
                ->options(fn (ResultListingContext $context): array => $context->categoryOptions())
                ->query(self::inCategory(...)),
            Filter::make('day')
                ->label('Day')
                ->schema([DatePicker::make('day')->label('Day')])
                ->query(self::onDay(...)),
        ];
    }

    private static function publicationColumn(): TextColumn
    {
        return TextColumn::make('publication')
            ->label('Publication')
            ->badge()
            ->state(fn (ResultVersion $record): string => self::publication($record)?->label($record->release_at) ?? '')
            ->color(fn (ResultVersion $record): string => self::publication($record)?->color() ?? 'gray')
            ->visibleFrom('md');
    }

    private static function publication(ResultVersion $record): ?PublicationStatus
    {
        return PublicationStatus::forVersion($record->round_id, $record->state, $record->release_at, $record->published_at);
    }

    private static function age(ResultVersion $record, Clock $clock): string
    {
        if ($record->submitted_at === null) {
            return '-';
        }

        return $record->submitted_at->diffForHumans($clock->now(), CarbonInterface::DIFF_ABSOLUTE);
    }

    /**
     * @return array<string, string>
     */
    private static function feedStateOptions(): array
    {
        $options = [];

        foreach (self::feedStates() as $value) {
            $options[$value] = VersionState::from($value)->label();
        }

        return $options;
    }

    public static function isUnverifiedVersion(ResultVersion $record): bool
    {
        return self::tag($record)?->isUnverified() === true;
    }

    private static function tag(ResultVersion $record): ?SummaryTag
    {
        return SummaryTag::of($record->state, $record->corrected);
    }

    private static function tagColor(ResultVersion $record): string
    {
        $tag = self::tag($record);

        return $tag instanceof SummaryTag ? ResultLabels::tagColor($tag) : 'gray';
    }

    private static function tagIcon(ResultVersion $record): ?Heroicon
    {
        return match (self::tag($record)) {
            SummaryTag::Submitted => Heroicon::OutlinedPaperAirplane,
            SummaryTag::UnderReview => Heroicon::OutlinedMagnifyingGlass,
            SummaryTag::Verified => Heroicon::OutlinedCheckCircle,
            SummaryTag::Corrected => Heroicon::OutlinedPencilSquare,
            SummaryTag::Rejected => Heroicon::OutlinedXCircle,
            null => null,
        };
    }

    private static function ranks(ResultVersion $record, ResultListingContext $context): string
    {
        return new SummaryText(DisplayTime::timezone(), BrandingLabel::tabulator())->ranks(self::lines($record, $context));
    }

    private static function periodLine(ResultVersion $record, ResultListingContext $context): ?string
    {
        $codes = $context->entryCodes($record->event_id);
        $sides = array_values($record->entries->map(static fn (ResultEntry $entry): array => [
            'code' => $codes[$entry->event_entry_id] ?? '?',
            'total' => $entry->raw_score === null ? null : (int) $entry->raw_score,
            'periods' => $entry->period_scores === null ? null : array_values(array_filter($entry->period_scores, is_int(...))),
        ])->all());

        return count($sides) === 2 ? PeriodScoreLine::of($sides[0], $sides[1]) : null;
    }

    public static function summary(ResultVersion $record, ResultListingContext $context): string
    {
        $tag = self::tag($record);

        if (! $tag instanceof SummaryTag) {
            return '';
        }

        return new SummaryText(DisplayTime::timezone(), BrandingLabel::tabulator())->build(self::input($record, $context, $tag));
    }

    /**
     * @return list<SummaryLine>
     */
    private static function lines(ResultVersion $record, ResultListingContext $context): array
    {
        $codes = $context->entryCodes($record->event_id);
        $colors = $context->entryColors($record->event_id);
        $lines = [];

        foreach ($record->entries as $entry) {
            $score = RawScore::toNumber(RawScore::fromStored($entry->raw_score === null ? null : (string) $entry->raw_score));
            $periods = $entry->period_scores === null ? null : array_values(array_filter($entry->period_scores, is_int(...)));
            $lines[] = new SummaryLine($codes[$entry->event_entry_id] ?? '?', $entry->status, $entry->rank, $score === null ? null : (string) $score, $periods, $colors[$entry->event_entry_id] ?? null);
        }

        return $lines;
    }

    private static function input(ResultVersion $record, ResultListingContext $context, SummaryTag $tag): SummaryInput
    {
        $round = $record->round_id === null ? null : $context->round($record->event_id, $record->round_id);
        $match = $context->matchSettings($record->event_id);

        return new SummaryInput(
            eventName: $context->eventName($record->event_id),
            categoryName: $context->categoryName($record->event_id),
            scopeLabel: $record->round_id === null ? null : $context->scopeLabel($record->event_id, $record->round_id),
            tag: $tag,
            lines: self::lines($record, $context),
            at: $tag === SummaryTag::Submitted ? $record->submitted_at : $record->approved_at,
            releaseAt: $record->release_at,
            withheld: self::publication($record) === PublicationStatus::NotPublished,
            isMatch: $round?->format === RoundFormat::Match,
            periodLabel: $match->periodLabel,
            regularPeriods: $match->extraPeriodLabel === null ? 0 : max($match->periodCount, $match->finalPeriodCount),
            venue: $context->venueName($round?->venueId),
            sideLabels: $match->sideLabels,
        );
    }

    /**
     * @param  Builder<ResultVersion>  $query
     * @param  array<string, mixed>  $data
     * @return Builder<ResultVersion>
     */
    private static function inCategory(Builder $query, array $data): Builder
    {
        $category = $data['value'] ?? null;

        if (! is_numeric($category)) {
            return $query;
        }

        return $query->whereIn('event_id', resolve(ResultListingContext::class)->eventIdsInCategory((int) $category));
    }

    /**
     * @param  Builder<ResultVersion>  $query
     * @param  array<string, mixed>  $data
     * @return Builder<ResultVersion>
     */
    private static function onDay(Builder $query, array $data): Builder
    {
        $day = $data['day'] ?? null;

        if (! is_string($day) || $day === '') {
            return $query;
        }

        $start = CarbonImmutable::parse($day, DisplayTime::timezone())->startOfDay();

        return $query->whereBetween('updated_at', [$start->utc(), $start->endOfDay()->utc()]);
    }
}
