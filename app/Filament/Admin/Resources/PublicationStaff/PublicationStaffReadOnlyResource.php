<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PublicationStaff;

use App\Features\Coverage\Models\PublicationStaff;
use App\Filament\Admin\Resources\PublicationStaff\Pages\ListPublicationStaff;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<PublicationStaff>
 */
final class PublicationStaffReadOnlyResource extends Resource
{
    protected static ?string $model = PublicationStaff::class;

    protected static ?string $slug = 'publication-staff';

    protected static ?string $modelLabel = 'staff member';

    protected static ?string $pluralModelLabel = 'publication staff';

    protected static ?string $navigationLabel = 'Publication staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 40;

    /**
     * @return Builder<PublicationStaff>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(PublicationStaff::getTableSchema())
            ->filters(PublicationStaff::getFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No publication staff yet')
            ->emptyStateDescription('Publication staff add the writers and photojournalists of this edition.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPublicationStaff::route('/'),
        ];
    }
}
