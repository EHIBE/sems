<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Tvp\Resources;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Support\ResultLabels;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultPath;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource\Pages\ListResultFeed;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryTag;
use App\Features\Submissions\Support\SummaryText;
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<ResultVersion>
 */
final class ResultFeedResource extends Resource
{
    public const string UNVERIFIED_NOTE = 'Unverified. Can change.';

    protected static ?string $model = ResultVersion::class;

    protected static ?string $slug = 'result-feed';

    protected static ?string $modelLabel = 'result';

    protected static ?string $pluralModelLabel = 'results';

    protected static ?string $navigationLabel = 'Live feed';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?int $navigationSort = 10;

    /**
     * @return Builder<ResultVersion>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('event_id', resolve(ResultListingContext::class)->eventIds())
            ->whereIn('state', self::feedStates())
            ->with('entries');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (ResultVersion $record): string => self::tag($record)?->label() ?? '')
                    ->icon(fn (ResultVersion $record): ?Heroicon => self::tagIcon($record))
                    ->color(fn (ResultVersion $record): string => self::tagColor($record))
                    ->description(fn (ResultVersion $record): ?View => ResultPath::of($record)),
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
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id)),
                TextColumn::make('ranks')
                    ->label('Result')
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => self::ranks($record, $context)),
                TextColumn::make('note')
                    ->label('Note')
                    ->state(fn (ResultVersion $record): string => self::tag($record)?->isUnverified() === true ? self::UNVERIFIED_NOTE : ''),
                TextColumn::make('updated_at')
                    ->label('Updated ('.DisplayTime::timezone().')')
                    ->dateTime('Y-m-d H:i', DisplayTime::timezone()),
                TextColumn::make('summary')
                    ->label('Summary')
                    ->state('Copy summary')
                    ->icon(Heroicon::OutlinedClipboardDocument)
                    ->copyable()
                    ->copyableState(fn (ResultVersion $record, ResultListingContext $context): string => self::summary($record, $context))
                    ->copyMessage('Summary copied'),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label('Status')
                    ->options(self::stateOptions()),
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(fn (ResultListingContext $context): array => $context->categoryOptions())
                    ->query(self::inCategory(...)),
                Filter::make('day')
                    ->label('Day')
                    ->schema([DatePicker::make('day')->label('Day')])
                    ->query(self::onDay(...)),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->paginationMode(PaginationMode::Cursor)
            ->defaultPaginationPageOption(ListResultFeed::DEFAULT_PER_PAGE)
            ->paginationPageOptions([ListResultFeed::DEFAULT_PER_PAGE, 50, ListResultFeed::MAX_PER_PAGE])
            ->emptyStateHeading('Nothing has been submitted yet')
            ->emptyStateDescription('Results appear here as soon as volunteers submit them, newest first. Unverified results are marked.')
            ->emptyStateIcon(Heroicon::OutlinedSignal)
            ->poll('30s')
            ->striped();
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListResultFeed::route('/'),
        ];
    }

    /**
     * @return list<string>
     */
    private static function feedStates(): array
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
     * @return array<string, string>
     */
    private static function stateOptions(): array
    {
        $options = [];

        foreach (self::feedStates() as $value) {
            $options[$value] = VersionState::from($value)->label();
        }

        return $options;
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
        return new SummaryText(DisplayTime::timezone())->ranks(self::lines($record, $context));
    }

    private static function summary(ResultVersion $record, ResultListingContext $context): string
    {
        $tag = self::tag($record);

        if (! $tag instanceof SummaryTag) {
            return '';
        }

        return new SummaryText(DisplayTime::timezone())->build(self::input($record, $context, $tag));
    }

    /**
     * @return list<SummaryLine>
     */
    private static function lines(ResultVersion $record, ResultListingContext $context): array
    {
        $codes = $context->entryCodes($record->event_id);
        $lines = [];

        foreach ($record->entries as $entry) {
            $lines[] = new SummaryLine($codes[$entry->event_entry_id] ?? '?', $entry->status, $entry->rank);
        }

        return $lines;
    }

    private static function input(ResultVersion $record, ResultListingContext $context, SummaryTag $tag): SummaryInput
    {
        $round = $record->round_id === null ? null : $context->scopeLabel($record->event_id, $record->round_id);

        return new SummaryInput(
            eventName: $context->eventName($record->event_id),
            categoryName: $context->categoryName($record->event_id),
            scopeLabel: $round,
            tag: $tag,
            lines: self::lines($record, $context),
            at: $tag === SummaryTag::Submitted ? $record->submitted_at : $record->approved_at,
            releaseAt: $record->release_at,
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
