<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\ResultFeed;

use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\ResultListingContext;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use App\Filament\Publication\Resources\ResultFeed\Tables\ResultFeedTable;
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
final class ResultFeedResource extends Resource
{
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
            ->whereIn('state', ResultVersion::feedStates())
            ->with('entries');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return ResultFeedTable::configure($table);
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
}
