<?php

declare(strict_types=1);

namespace App\Filament\Components\Tables;

use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\ReportDirection;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Queries\DeductionReportNames;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class DeductionReportTable
{
    public const string TIME_FORMAT = 'j M Y, g:i A';

    /**
     * @param  array<int, Action|ActionGroup>  $recordActions
     */
    public static function configure(Table $table, array $recordActions, string $emptyDescription): Table
    {
        $names = resolve(DeductionReportNames::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('photos'))
            ->columns([
                TextColumn::make('team_id')
                    ->label('Team')
                    ->state(fn (DeductionReport $record): string => $names->team($record))
                    ->weight(FontWeight::Bold)
                    ->description(fn (DeductionReport $record): string => $names->event($record).($record->round_id === null ? '' : ', '.$names->round($record))),
                TextColumn::make('direction')
                    ->label('Kind')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('points_tenths')
                    ->label('Points')
                    ->state(fn (DeductionReport $record): string => $record->isAddition() ? '+'.PointsText::fromTenths($record->points_tenths ?? 0) : ($record->kind === DeductionKind::Fixed ? '-'.PointsText::fromTenths($record->points_tenths ?? 0) : '-'.$record->amountText()))
                    ->color(fn (DeductionReport $record): string => $record->direction->getColor())
                    ->weight(FontWeight::Medium)
                    ->sortable(),
                TextColumn::make('guideline_article')
                    ->label('Guideline article')
                    ->limit(40)
                    ->tooltip(fn (DeductionReport $record): string => $record->guideline_article)
                    ->searchable(['guideline_article', 'note'])
                    ->visibleFrom('md'),
                TextColumn::make('occurred_at')
                    ->label('Time')
                    ->formatStateUsing(fn (DeductionReport $record): string => DisplayTimezone::format($record->occurred_at, self::TIME_FORMAT))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('photos_count')
                    ->label('Photos')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->alignCenter()
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->description(fn (DeductionReport $record): ?string => $names->person($record, $record->reviewed_by)),
                TextColumn::make('filed_by')
                    ->label('Filed by')
                    ->state(fn (DeductionReport $record): string => $names->person($record, $record->filed_by) ?? '-')
                    ->description(fn (DeductionReport $record): string => DisplayTimezone::format($record->created_at, self::TIME_FORMAT))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->label('Kind')
                    ->options(ReportDirection::class),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(DeductionReportStatus::class),
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->options(fn (): array => $names->reportableEvents(EditionScope::current()->id ?? 0))
                    ->searchable(),
                SelectFilter::make('category_id')
                    ->label('Category total')
                    ->options(fn (): array => $names->reportableCategories(EditionScope::current()->id ?? 0)),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->emptyStateHeading('No deduction or addition reports')
            ->emptyStateDescription($emptyDescription)
            ->recordAction(null)
            ->recordActions($recordActions);
    }
}
