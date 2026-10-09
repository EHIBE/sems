<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources;

use App\Features\Directory\Actions\DeleteVenueAction;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\CreateVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\EditVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\ListVenues;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Filament\Ssg\Support\ProblemNotification;
use App\Features\Directory\Models\Venue;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->trim()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            Textarea::make('notes')
                ->label('Notes')
                ->trim()
                ->rows(3)
                ->maxLength(2000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Notes')
                    ->limit(80)
                    ->placeholder('None'),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make(),
                self::makeDeleteAction(),
            ]);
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
