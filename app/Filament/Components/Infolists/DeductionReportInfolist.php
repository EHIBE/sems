<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\DeductionReportPhoto;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Queries\DeductionReportNames;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Components\Tables\DeductionReportTable;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

final class DeductionReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $names = resolve(DeductionReportNames::class);

        return $schema->columns(1)->components([
            Section::make('Infraction')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    TextEntry::make('status')->label('Status')->badge(),
                    TextEntry::make('direction')->label('Kind of report')->badge(),
                    TextEntry::make('points_tenths')
                        ->label(fn (DeductionReport $record): string => $record->isAddition() ? 'Points added' : 'Points to deduct')
                        ->state(fn (DeductionReport $record): string => $record->kind === DeductionKind::Fixed ? PointsText::fromTenths($record->points_tenths ?? 0) : $record->amountText())
                        ->color(fn (DeductionReport $record): string => $record->direction->getColor())
                        ->size(TextSize::Large),
                    TextEntry::make('guideline_article')->label(fn (DeductionReport $record): string => $record->isAddition() ? 'Title' : 'Guideline article'),
                    TextEntry::make('team_id')->label('Team')->state(fn (DeductionReport $record): string => $names->team($record)),
                    TextEntry::make('event_id')->label(fn (DeductionReport $record): string => $record->isAddition() ? 'Adds points to' : 'Takes points from')->state(fn (DeductionReport $record): string => $names->event($record)),
                    TextEntry::make('round_id')->label('Round')->state(fn (DeductionReport $record): string => $names->round($record) ?? 'Whole event')->hidden(fn (DeductionReport $record): bool => $record->category_id !== null),
                    TextEntry::make('occurred_at')
                        ->label('Infraction time')
                        ->state(fn (DeductionReport $record): string => DisplayTimezone::format($record->occurred_at, DeductionReportTable::TIME_FORMAT)),
                    TextEntry::make('filed_by')
                        ->label('Filed by')
                        ->state(fn (DeductionReport $record): string => ($names->person($record, $record->filed_by) ?? '-').', '.DisplayTimezone::format($record->created_at, DeductionReportTable::TIME_FORMAT)),
                    TextEntry::make('note')->label(fn (DeductionReport $record): string => $record->isAddition() ? 'Reason' : 'Note')->columnSpanFull(),
                ]),
            Section::make('Evidence photos')
                ->icon(Heroicon::OutlinedPhoto)
                ->description('As SSG uploaded them, re-encoded without location data. A photo that does not load is unavailable.')
                ->schema(fn (DeductionReport $record): array => self::photos($record)),
            Section::make('Review')
                ->icon(Heroicon::OutlinedScale)
                ->columns(['default' => 1, 'sm' => 2])
                ->visible(fn (DeductionReport $record): bool => ! $record->status->isPending() || $record->review_reason !== null)
                ->schema([
                    TextEntry::make('reviewed_by')
                        ->label('Reviewed by')
                        ->state(fn (DeductionReport $record): string => $names->person($record, $record->reviewed_by) ?? '-')
                        ->visible(fn (DeductionReport $record): bool => $record->reviewed_by !== null),
                    TextEntry::make('reviewed_at')
                        ->label('Reviewed at')
                        ->state(fn (DeductionReport $record): string => DisplayTimezone::format($record->reviewed_at, DeductionReportTable::TIME_FORMAT))
                        ->visible(fn (DeductionReport $record): bool => $record->reviewed_at !== null),
                    TextEntry::make('review_reason')
                        ->label(fn (DeductionReport $record): string => $record->status === DeductionReportStatus::Rejected ? 'Why it was rejected' : 'Why it returned to pending')
                        ->visible(fn (DeductionReport $record): bool => $record->review_reason !== null)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * @return array<int, Grid|Text>
     */
    private static function photos(DeductionReport $report): array
    {
        if ($report->photos->isEmpty()) {
            return [Text::make('No evidence photo is attached.')];
        }

        return [
            Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])->schema(array_values($report->photos->map(
                static fn (DeductionReportPhoto $photo, int $index): Image => Image::make(route('staff.evidence-photos.show', ['photo' => $photo->id]), 'Evidence photo '.($index + 1))
                    ->imageHeight('18rem'),
            )->all())),
        ];
    }
}
