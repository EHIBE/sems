<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\PublicationStaff;

use App\Features\Coverage\Models\PublicationStaff;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Publication\Resources\PublicationStaff\Pages\ManagePublicationStaff;
use App\Filament\Publication\Resources\PublicationStaff\Schemas\PublicationStaffForm;
use App\Filament\Publication\Resources\PublicationStaff\Tables\PublicationStaffTable;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<PublicationStaff>
 */
final class PublicationStaffResource extends Resource
{
    protected static ?string $model = PublicationStaff::class;

    protected static ?string $slug = 'publication-staff';

    protected static ?string $modelLabel = 'staff member';

    protected static ?string $pluralModelLabel = 'publication staff';

    protected static ?string $navigationLabel = 'Publication staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<PublicationStaff>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return PublicationStaffForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PublicationStaffTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePublicationStaff::route('/'),
        ];
    }
}
