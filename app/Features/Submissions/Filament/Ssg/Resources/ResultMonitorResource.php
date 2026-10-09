<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Ssg\Resources;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource\Pages\ListResultMonitor;
use App\Features\Submissions\Filament\Support\ResultLabels;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Shared\Support\Clock;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<ResultVersion>
 */
final class ResultMonitorResource extends Resource
{
    private const string LATEST_PER_SCOPE = 'version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key)';

    protected static ?string $model = ResultVersion::class;

    protected static ?string $slug = 'result-monitor';

    protected static ?string $modelLabel = 'result';

    protected static ?string $pluralModelLabel = 'results';

    protected static ?string $navigationLabel = 'Result monitor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Results';

    protected static ?int $navigationSort = 10;

    /**
     * @return Builder<ResultVersion>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('event_id', resolve(ResultListingContext::class)->eventIds())
            ->whereRaw(self::LATEST_PER_SCOPE)
            ->withCount('attachments');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event_name')
                    ->label('Event')
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->eventName($record->event_id)),
                TextColumn::make('scope')
                    ->label('Scope')
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id)),
                TextColumn::make('version_number')
                    ->label('Version')
                    ->sortable(),
                TextColumn::make('state')
                    ->label('State')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof VersionState ? $state->label() : '')
                    ->color(fn (mixed $state): string => $state instanceof VersionState ? ResultLabels::stateColor($state) : 'gray')
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Age')
                    ->state(fn (ResultVersion $record, Clock $clock): string => self::age($record, $clock))
                    ->sortable(),
                TextColumn::make('created_by')
                    ->label('Entered by')
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->actorName($record->created_by)),
                TextColumn::make('photos')
                    ->label('Photos')
                    ->state(fn (ResultVersion $record): string => $record->attachments_count.' of '.$record->photos_expected),
                TextColumn::make('updated_at')
                    ->label('Last change ('.DisplayTime::timezone().')')
                    ->dateTime('Y-m-d H:i', DisplayTime::timezone())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label('State')
                    ->options(ResultLabels::stateOptions()),
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->options(fn (ResultListingContext $context): array => $context->eventOptions())
                    ->searchable(),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->defaultPaginationPageOption(ListResultMonitor::DEFAULT_PER_PAGE)
            ->paginationPageOptions([ListResultMonitor::DEFAULT_PER_PAGE, 50, ListResultMonitor::MAX_PER_PAGE])
            ->emptyStateHeading('No results have been submitted yet')
            ->striped();
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListResultMonitor::route('/'),
        ];
    }

    private static function age(ResultVersion $record, Clock $clock): string
    {
        if ($record->submitted_at === null) {
            return '-';
        }

        return $record->submitted_at->diffForHumans($clock->now(), CarbonInterface::DIFF_ABSOLUTE);
    }
}
