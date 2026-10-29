<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Ssg\Resources;

use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource\Pages\ListResultMonitor;
use App\Features\Submissions\Filament\Support\LatestVersionPerScope;
use App\Features\Submissions\Filament\Support\ResultLabels;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultPath;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Shared\Filament\PanelNavigationGroup;
use App\Shared\Support\Clock;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<ResultVersion>
 */
final class ResultMonitorResource extends Resource
{
    protected static ?string $model = ResultVersion::class;

    protected static ?string $slug = 'result-monitor';

    protected static ?string $modelLabel = 'result';

    protected static ?string $pluralModelLabel = 'results';

    protected static ?string $navigationLabel = 'Result monitor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?int $navigationSort = 10;

    /**
     * @return Builder<ResultVersion>
     */
    public static function getEloquentQuery(): Builder
    {
        return LatestVersionPerScope::apply(
            parent::getEloquentQuery()->whereIn('event_id', resolve(ResultListingContext::class)->eventIds()),
        )->withCount('attachments');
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
                    ->description(fn (ResultVersion $record, ResultListingContext $context): string => $context->categoryName($record->event_id))
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->eventName($record->event_id)),
                TextColumn::make('scope')
                    ->label('Scope')
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id)),
                TextColumn::make('version_number')
                    ->label('Version')
                    ->prefix('v')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('state')
                    ->label('State')
                    ->badge()
                    ->description(fn (ResultVersion $record): ?View => ResultPath::of($record))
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
                    ->icon(Heroicon::OutlinedPhoto)
                    ->state(fn (ResultVersion $record): string => $record->attachments_count.' of '.$record->photos_expected)
                    ->toggleable(),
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
            ->emptyStateDescription('Results entered by volunteers for the current edition appear here, with the latest version of each.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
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
