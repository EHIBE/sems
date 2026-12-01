<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Infolists\DeductionReportInfolist;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<DeductionReport>
 */
abstract class DeductionReportResourceBase extends Resource
{
    protected static ?string $model = DeductionReport::class;

    protected static ?string $slug = 'deduction-reports';

    protected static ?string $modelLabel = 'deduction report';

    protected static ?string $navigationLabel = 'Deduction reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?int $navigationSort = 8;

    protected static bool $isGloballySearchable = false;

    /**
     * @return Builder<DeductionReport>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery())->with('photos');
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeductionReportInfolist::configure($schema);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $pending = EditionScope::apply(DeductionReport::query())->where('status', DeductionReportStatus::Pending)->count();

        return $pending === 0 ? null : (string) $pending;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Pending review';
    }
}
