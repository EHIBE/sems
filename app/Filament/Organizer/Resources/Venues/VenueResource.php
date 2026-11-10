<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Venues;

use App\Features\Directory\Actions\DeleteVenueAction;
use App\Features\Directory\Models\Venue;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Resources\Venues\Pages\CreateVenue;
use App\Filament\Organizer\Resources\Venues\Pages\EditVenue;
use App\Filament\Organizer\Resources\Venues\Pages\ListVenues;
use App\Filament\Organizer\Resources\Venues\Schemas\VenueForm;
use App\Filament\Organizer\Resources\Venues\Tables\VenueTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return VenueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VenueTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListVenues::route('/'),
            'create' => CreateVenue::route('/create'),
            'edit' => EditVenue::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Venue $record, DeleteVenueAction $deleteVenue): bool {
                try {
                    $deleteVenue->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
