<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\ResultMonitor;

use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\LatestVersionPerScope;
use App\Filament\Components\Queries\ResultListingContext;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use App\Filament\Organizer\Resources\ResultMonitor\Tables\ResultMonitorTable;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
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
        return LatestVersionPerScope::official(
            parent::getEloquentQuery()->whereIn('event_id', resolve(ResultListingContext::class)->eventIds()),
        )->withCount('attachments');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return ResultMonitorTable::configure($table);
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
}
