<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports;

use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Actions\DeductionReportActions;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Resources\DeductionReportResourceBase;
use App\Filament\Components\Tables\DeductionReportTable;
use App\Filament\Organizer\Resources\DeductionReports\Pages\CreateDeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\Pages\EditDeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\Pages\ListDeductionReports;
use App\Filament\Organizer\Resources\DeductionReports\Pages\ViewDeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\Schemas\DeductionReportForm;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class DeductionReportResource extends DeductionReportResourceBase
{
    public static function form(Schema $schema): Schema
    {
        return DeductionReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeductionReportTable::configure($table, [
            RowActionGroup::make([
                ViewAction::make(),
                EditAction::make()->visible(fn (DeductionReport $record): bool => DeductionReportActions::isOwnPending($record)),
                DeductionReportActions::withdraw(),
            ]),
        ], 'When an officer catches a team breaking an event guideline, file a report here with the article, a note and photos. COA reviews it.');
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof DeductionReport && DeductionReportActions::isOwnPending($record);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDeductionReports::route('/'),
            'create' => CreateDeductionReport::route('/create'),
            'view' => ViewDeductionReport::route('/{record}'),
            'edit' => EditDeductionReport::route('/{record}/edit'),
        ];
    }
}
